<?php

namespace App\Controllers;

use App\Models\CalendarReminderHistoryModel;
use App\Models\CalendarReminderModel;

class CalendarController extends BaseController
{
    protected CalendarReminderModel $reminderModel;
    protected CalendarReminderHistoryModel $historyModel;

    public function __construct()
    {
        CalendarReminderModel::ensureSchema();
        CalendarReminderModel::ensureMonthlyRecurringTasks();
        $this->reminderModel = new CalendarReminderModel();
        $this->historyModel  = new CalendarReminderHistoryModel();
    }

    private function logHistory(int $reminderId, string $title, string $action, string $summary, ?array $oldVals = null, ?array $newVals = null): void
    {
        $userName = trim((string) (session('name') ?: session('username') ?: 'System'));
        $this->historyModel->insert([
            'reminder_id'     => $reminderId,
            'reminder_title'  => mb_substr($title, 0, 150),
            'action'          => $action,
            'summary'         => $summary,
            'old_values'      => $oldVals !== null ? json_encode($oldVals) : null,
            'new_values'      => $newVals !== null ? json_encode($newVals) : null,
            'changed_by'      => session('user_id') ?: null,
            'changed_by_name' => mb_substr($userName, 0, 120),
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            'new'           => 'New',
            'yet_to_assign' => 'Yet to Assign',
            'in_progress'   => 'In Progress',
            'rescheduled'   => 'Rescheduled',
            'completed'     => 'Completed',
            'cancelled'     => 'Cancelled',
            default         => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private const STATUSES   = ['new', 'yet_to_assign', 'in_progress', 'rescheduled', 'completed', 'cancelled'];
    private const PRIORITIES = ['low', 'medium', 'high'];

    /**
     * Normalise a requested status. Allocating an employee to a brand-new task moves it to In Progress;
     * In Progress / Yet to Assign are always derived from whether an employee is assigned.
     */
    private function resolveStatus(string $requestedStatus, int $assignedTo, bool $justAllocated = false): string
    {
        if (!in_array($requestedStatus, self::STATUSES, true)) {
            $requestedStatus = '';
        }
        if ($requestedStatus === 'new' && $assignedTo > 0 && $justAllocated) {
            return 'in_progress';
        }
        if (in_array($requestedStatus, ['new', 'rescheduled', 'completed', 'cancelled'], true)) {
            return $requestedStatus;
        }
        return $assignedTo > 0 ? 'in_progress' : 'yet_to_assign';
    }

    private function normalizePriority(?string $p, string $fallback = 'medium'): string
    {
        $p = strtolower(trim((string) $p));
        return in_array($p, self::PRIORITIES, true) ? $p : $fallback;
    }

    /**
     * An employee can be (re)assigned only if active and not deleted. The current assignee is always kept valid.
     */
    private function assigneeError(int $assignedTo, int $currentAssignee = 0): ?string
    {
        if ($assignedTo <= 0 || $assignedTo === $currentAssignee) {
            return null;
        }
        $row = \Config\Database::connect()->table('employees')
            ->select('id')
            ->where('id', $assignedTo)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        return $row ? null : 'Selected employee is not available (inactive or not found).';
    }

    /**
     * Re-arm the reminder (is_notified = 0) whenever the schedule, assignee, or open/closed state changes,
     * otherwise a rescheduled / reassigned / reopened task would never notify again.
     */
    private function applyNotifyReset(array $reminder, array &$updateData): void
    {
        $dateChanged = isset($updateData['reminder_date']) && (string) $updateData['reminder_date'] !== (string) $reminder['reminder_date'];
        $timeChanged = array_key_exists('reminder_time', $updateData)
            && substr((string) ($updateData['reminder_time'] ?? ''), 0, 5) !== substr((string) ($reminder['reminder_time'] ?? ''), 0, 5);
        $assigneeChanged = array_key_exists('assigned_to', $updateData)
            && (int) ($updateData['assigned_to'] ?? 0) !== (int) ($reminder['assigned_to'] ?? 0);
        $reopened = isset($updateData['status'])
            && in_array($reminder['status'], ['completed', 'cancelled'], true)
            && !in_array($updateData['status'], ['completed', 'cancelled'], true);

        if ($dateChanged || $timeChanged || $assigneeChanged || $reopened) {
            $updateData['is_notified'] = 0;
        }
    }

    /**
     * Active employees for the assignee dropdown. The currently assigned employee is always included
     * (flagged inactive when applicable) so saving the form never silently unassigns them.
     */
    private function activeEmployees(int $includeId = 0): array
    {
        $db = \Config\Database::connect();
        $b  = $db->table('employees')
            ->select("id, CASE WHEN status = 'active' AND deleted_at IS NULL THEN TRIM(CONCAT(first_name, ' ', last_name)) ELSE CONCAT(TRIM(CONCAT(first_name, ' ', last_name)), ' (inactive)') END AS full_name", false)
            ->groupStart()
                ->groupStart()->where('status', 'active')->where('deleted_at', null)->groupEnd();
        if ($includeId > 0) {
            $b->orWhere('id', $includeId);
        }
        return $b->groupEnd()
            ->orderBy('first_name', 'ASC')
            ->orderBy('last_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function employeeName(?int $empId): string
    {
        if (!$empId || $empId <= 0) {
            return 'Unassigned';
        }
        $db  = \Config\Database::connect();
        $row = $db->table('employees')
            ->select("TRIM(CONCAT(first_name, ' ', last_name)) AS full_name", false)
            ->where('id', $empId)
            ->get()
            ->getRowArray();
        return ($row && $row['full_name'] !== '') ? $row['full_name'] : ('Employee #' . $empId);
    }

    private function todayIst(): string
    {
        try {
            return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
        } catch (\Throwable $e) {
            return date('Y-m-d');
        }
    }

    /**
     * Show calendar view
     */
    public function index()
    {
        $db = \Config\Database::connect();
        $reminders = $db->table('calendar_reminders r')
            ->select("r.*, TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS assigned_name", false)
            ->join('employees e', 'e.id = r.assigned_to', 'left')
            ->orderBy('r.reminder_date', 'ASC')
            ->orderBy('r.reminder_time', 'ASC')
            ->get()
            ->getResultArray();

        $data = [
            'title'     => 'Calendar & Tasks',
            'reminders' => $reminders,
            'employees' => $this->activeEmployees(),
            'today'     => $this->todayIst(),
        ];

        return view('calendar/index', $data);
    }

    /**
     * Show all uncompleted task notifications for current and past days
     */
    public function notifications()
    {
        $notifications = (can('calendar.view') || session('role') === 'admin')
            ? $this->reminderModel->getPendingNotifications()
            : [];
        $chequeNotifications = (can('cheque_deposit.view') || session('role') === 'admin')
            ? (new \App\Models\ChequeDepositModel())->getPendingNotifications()
            : [];
        $canBillNotif = can('bill.view') || session('role') === 'admin';
        $billModelForNotif = $canBillNotif ? new \App\Models\BillModel() : null;
        $billCopyNotifications = $billModelForNotif ? $billModelForNotif->getPendingCopyNotifications(30, 50) : [];
        $billTransportNotifications = $billModelForNotif ? $billModelForNotif->getPendingTransportNotifications(50) : [];

        $canInvNotif = can('invoice.view') || session('role') === 'admin';
        $invoiceTransportNotifications = $canInvNotif
            ? (new \App\Models\InvoiceModel())->getPendingTransportNotifications(30, 50)
            : [];

        return view('calendar/notifications', [
            'title'                         => 'Notifications',
            'notifications'                 => $notifications,
            'chequeNotifications'           => $chequeNotifications,
            'billCopyNotifications'         => $billCopyNotifications,
            'billTransportNotifications'    => $billTransportNotifications,
            'invoiceTransportNotifications' => $invoiceTransportNotifications,
            'employees'                     => $this->activeEmployees(),
            'today'                         => $this->todayIst(),
        ]);
    }

    /**
     * Dedicated Create Task / Reminder page
     */
    public function create()
    {
        $prefillDate = trim((string) ($this->request->getGet('date') ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefillDate)) {
            $prefillDate = date('Y-m-d');
        }

        return view('calendar/form', [
            'title'       => 'Create Task / Reminder',
            'reminder'    => null,
            'prefillDate' => $prefillDate,
            'employees'   => $this->activeEmployees(),
            'history'     => [],
        ]);
    }

    /**
     * View single Task / Reminder with its own history
     */
    public function view(int $id)
    {
        $db = \Config\Database::connect();
        $reminder = $db->table('calendar_reminders r')
            ->select("r.*, TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS assigned_name", false)
            ->join('employees e', 'e.id = r.assigned_to', 'left')
            ->where('r.id', $id)
            ->get()
            ->getRowArray();

        if (!$reminder) {
            return redirect()->to(site_url('calendar'))->with('error', 'Task / Reminder not found.');
        }

        $history = $this->historyModel
            ->where('reminder_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('calendar/view', [
            'title'     => 'View Task - ' . $reminder['title'],
            'reminder'  => $reminder,
            'employees' => $this->activeEmployees((int) ($reminder['assigned_to'] ?? 0)),
            'history'   => $history,
            'today'     => $this->todayIst(),
        ]);
    }

    /**
     * Dedicated Edit Task / Reminder page (with task history)
     */
    public function edit(int $id)
    {
        $reminder = $this->reminderModel->find($id);
        if (!$reminder) {
            return redirect()->to(site_url('calendar'))->with('error', 'Task / Reminder not found.');
        }

        $history = $this->historyModel
            ->where('reminder_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('calendar/form', [
            'title'     => 'Edit Task / Reminder',
            'reminder'  => $reminder,
            'employees' => $this->activeEmployees((int) ($reminder['assigned_to'] ?? 0)),
            'history'   => $history,
        ]);
    }

    /**
     * Task & Calendar History log page
     */
    public function history()
    {
        $history = $this->historyModel
            ->orderBy('id', 'DESC')
            ->findAll(250);

        return view('calendar/history', [
            'title'   => 'Calendar & Task History',
            'history' => $history,
        ]);
    }

    /**
     * Get reminders for FullCalendar (AJAX)
     */
    public function fetchEvents()
    {
        $start = substr(trim((string) $this->request->getGet('start')), 0, 10);
        $end   = substr(trim((string) $this->request->getGet('end')), 0, 10);

        $db = \Config\Database::connect();
        $builder = $db->table('calendar_reminders r')
            ->select("r.*, TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS assigned_name", false)
            ->join('employees e', 'e.id = r.assigned_to', 'left');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $builder->where('r.reminder_date >=', $start);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $builder->where('r.reminder_date <=', $end);
        }
        $reminders = $builder->orderBy('r.reminder_date', 'ASC')->get()->getResultArray();

        $events = [];
        foreach ($reminders as $reminder) {
            $color = '#28a745';
            if ($reminder['priority'] === 'high') {
                $color = '#dc3545';
            } elseif ($reminder['priority'] === 'medium') {
                $color = '#ffc107';
            }
            if ($reminder['status'] === 'completed') {
                $color = '#6c757d';
            } elseif ($reminder['status'] === 'cancelled') {
                $color = '#adb5bd';
            }

            $events[] = [
                'id'            => $reminder['id'],
                'title'         => $reminder['title'],
                'start'         => $reminder['reminder_date'] . ($reminder['reminder_time'] ? 'T' . $reminder['reminder_time'] : ''),
                'description'   => $reminder['description'],
                'color'         => $color,
                'status'        => $reminder['status'],
                'priority'      => $reminder['priority'],
                'assigned_name' => $reminder['assigned_name'] ?? '',
            ];
        }

        return $this->response->setJSON($events);
    }

    /**
     * Store new reminder (supports both form POST and AJAX JSON)
     */
    public function store()
    {
        $rules = [
            'title'         => 'required|min_length[3]|max_length[100]',
            'reminder_date' => 'required|valid_date',
        ];

        if (!$this->validate($rules)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors'  => $this->validator->getErrors(),
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $time       = trim((string) $this->request->getPost('reminder_time'));
        $assignedTo = (int) ($this->request->getPost('assigned_to') ?? 0);
        if ($err = $this->assigneeError($assignedTo)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $err, 'errors' => ['assigned_to' => $err]]);
            }
            return redirect()->back()->withInput()->with('error', $err);
        }
        $reqStatus  = trim((string) ($this->request->getPost('status') ?? ''));
        $status     = $this->resolveStatus($reqStatus, $assignedTo, $assignedTo > 0);
        $data = [
            'title'         => trim((string) $this->request->getPost('title')),
            'description'   => trim((string) $this->request->getPost('description')),
            'reminder_date' => $this->request->getPost('reminder_date'),
            'reminder_time' => $time !== '' ? $time : null,
            'priority'      => $this->normalizePriority($this->request->getPost('priority')),
            'assigned_to'   => $assignedTo > 0 ? $assignedTo : null,
            'status'        => $status,
        ];

        if ($this->reminderModel->save($data)) {
            $newId = (int) $this->reminderModel->getInsertID();
            $empLabel = $assignedTo > 0 ? ' | Assigned to: ' . $this->employeeName($assignedTo) : '';
            $this->logHistory(
                $newId,
                $data['title'],
                'created',
                'Created task for ' . date('d M Y', strtotime($data['reminder_date'])) . ' (' . ucfirst($data['priority']) . ' priority)' . $empLabel,
                null,
                $data
            );

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'id' => $newId, 'message' => 'Reminder added successfully']);
            }
            return redirect()->to(site_url('calendar'))->with('success', 'Task / Reminder created successfully.');
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to save reminder']);
        }
        return redirect()->back()->withInput()->with('error', 'Failed to save task.');
    }

    /**
     * Update allocation, status, progress description, and optional follow-up/reschedule date
     * (Supports both normal POST from View page and AJAX POST from Quick Update modal)
     */
    public function logProgress(int $id)
    {
        $isAjax   = $this->request->isAJAX();
        $reminder = $this->reminderModel->find($id);
        if (!$reminder) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => 'Task / Reminder not found.']);
            }
            return redirect()->to(site_url('calendar'))->with('error', 'Task / Reminder not found.');
        }

        $req          = $this->request;
        $todayIst     = $this->todayIst();
        $assignedTo   = (int) ($req->getPost('assigned_to') ?? 0);
        $oldEmpId     = (int) ($reminder['assigned_to'] ?? 0);
        if ($err = $this->assigneeError($assignedTo, $oldEmpId)) {
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => $err]);
            }
            return redirect()->back()->withInput()->with('error', $err);
        }

        $reqStatus    = trim((string) ($req->getPost('status') ?? $reminder['status']));
        $reqPriority  = trim((string) ($req->getPost('priority') ?? ''));
        $progressNote = trim((string) ($req->getPost('progress_note') ?? ''));
        $nextDate     = trim((string) ($req->getPost('next_date') ?? ''));
        $moveDate     = $req->getPost('update_reminder_date') === '1' || $reqStatus === 'rescheduled';

        $justAllocated = ($oldEmpId === 0 && $assignedTo > 0);
        $newStatus     = $this->resolveStatus($reqStatus, $assignedTo, $justAllocated);

        // Next / Reschedule date is OPTIONAL unless user explicitly selects Rescheduled
        if ($newStatus === 'rescheduled' && $nextDate === '') {
            $msg = 'Please choose a new date to reschedule this task.';
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => $msg]);
            }
            return redirect()->back()->withInput()->with('error', $msg);
        }
        if ($nextDate !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nextDate)) {
                $msg = 'Please enter a valid date.';
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => $msg]);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }
            if ($nextDate < $todayIst) {
                $msg = 'New date cannot be in the past (choose today or a future date).';
                if ($isAjax) {
                    return $this->response->setJSON(['success' => false, 'message' => $msg]);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }
        }
        if ($nextDate !== '' && $moveDate && (string) $reminder['reminder_date'] !== $nextDate
            && $reqStatus === (string) $reminder['status']
            && !in_array($newStatus, ['completed', 'cancelled'], true)) {
            $newStatus = 'rescheduled';
        }

        $updateData = [
            'assigned_to' => $assignedTo > 0 ? $assignedTo : null,
            'status'      => $newStatus,
        ];
        if ($reqPriority !== '' && in_array(strtolower($reqPriority), self::PRIORITIES, true)) {
            $updateData['priority'] = strtolower($reqPriority);
        }
        if ($nextDate !== '' && $moveDate) {
            $updateData['reminder_date'] = $nextDate;
        }
        $this->applyNotifyReset($reminder, $updateData);

        $summaryParts = [];
        $oldVals      = [];
        $newVals      = [];

        if ($oldEmpId !== $assignedTo) {
            $oldEmp = $this->employeeName($oldEmpId > 0 ? $oldEmpId : null);
            $newEmp = $this->employeeName($assignedTo > 0 ? $assignedTo : null);
            $oldVals['assigned_to'] = $oldEmp;
            $newVals['assigned_to'] = $newEmp;
            $summaryParts[] = 'Assigned To: "' . $oldEmp . '" → "' . $newEmp . '"';
        }

        if ((string) $reminder['status'] !== $newStatus) {
            $oldSt = self::statusLabel((string) $reminder['status']);
            $newSt = self::statusLabel($newStatus);
            $oldVals['status'] = $oldSt;
            $newVals['status'] = $newSt;
            $summaryParts[] = 'Status: "' . $oldSt . '" → "' . $newSt . '"';
        }

        if (isset($updateData['priority']) && (string) $reminder['priority'] !== (string) $updateData['priority']) {
            $oldVals['priority'] = ucfirst((string) $reminder['priority']);
            $newVals['priority'] = ucfirst((string) $updateData['priority']);
            $summaryParts[] = 'Priority: "' . ucfirst((string) $reminder['priority']) . '" → "' . ucfirst((string) $updateData['priority']) . '"';
        }

        if ($nextDate !== '') {
            if ($moveDate && (string) $reminder['reminder_date'] !== $nextDate) {
                $oldVals['reminder_date'] = $reminder['reminder_date'];
                $newVals['reminder_date'] = $nextDate;
                $summaryParts[] = 'Rescheduled: ' . date('d M Y', strtotime($reminder['reminder_date'])) . ' → ' . date('d M Y', strtotime($nextDate));
            } else {
                $newVals['follow_up_date'] = $nextDate;
                $summaryParts[] = 'Next Follow-up Date: ' . date('d M Y', strtotime($nextDate));
            }
        }

        if ($progressNote !== '') {
            $newVals['progress'] = $progressNote;
            $summaryParts[] = 'Progress: ' . $progressNote;
        }

        if (empty($summaryParts)) {
            $msg = 'No changes or progress note entered.';
            if ($isAjax) {
                return $this->response->setJSON(['success' => false, 'message' => $msg]);
            }
            return redirect()->to(site_url('calendar/view/' . $id))->with('error', $msg);
        }

        $this->reminderModel->update($id, $updateData);

        $action = 'progress';
        if (isset($newVals['status'])) {
            if ($newStatus === 'completed') {
                $action = 'completed';
            } elseif ($newStatus === 'cancelled') {
                $action = 'cancelled';
            } elseif (in_array($reminder['status'], ['completed', 'cancelled'], true)) {
                $action = 'reopened';
            }
        } elseif (isset($newVals['assigned_to']) && $progressNote === '' && $nextDate === '') {
            $action = 'reassigned';
        }

        $this->logHistory($id, (string) $reminder['title'], $action, implode(' | ', $summaryParts), $oldVals ?: null, $newVals ?: null);

        if ($isAjax) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Task updated successfully.',
            ]);
        }
        return redirect()->to(site_url('calendar/view/' . $id))->with('success', 'Task progress & history updated.');
    }

    /**
     * Update reminder status or details and record field-level history
     */
    public function update($id)
    {
        $id       = (int) $id;
        $reminder = $this->reminderModel->find($id);
        if (!$reminder) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Reminder not found']);
            }
            return redirect()->to(site_url('calendar'))->with('error', 'Task / Reminder not found.');
        }

        $post = $this->request->getPost();

        // Full form update vs quick status toggle
        $isFullForm = array_key_exists('title', $post);
        if ($isFullForm) {
            $rules = [
                'title'         => 'required|min_length[3]|max_length[100]',
                'reminder_date' => 'required|valid_date',
            ];
            if (!$this->validate($rules)) {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Validation failed', 'errors' => $this->validator->getErrors()]);
                }
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
            $time       = trim((string) ($post['reminder_time'] ?? ''));
            $assignedTo = (int) ($post['assigned_to'] ?? 0);
            $oldEmpId   = (int) ($reminder['assigned_to'] ?? 0);
            if ($err = $this->assigneeError($assignedTo, $oldEmpId)) {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON(['success' => false, 'message' => $err, 'errors' => ['assigned_to' => $err]]);
                }
                return redirect()->back()->withInput()->with('error', $err);
            }
            $reqStatus     = (string) ($post['status'] ?? $reminder['status']);
            $justAllocated = ($oldEmpId === 0 && $assignedTo > 0);
            if ((string) $post['reminder_date'] !== (string) $reminder['reminder_date']
                && $reqStatus === (string) $reminder['status']
                && !in_array($reqStatus, ['completed', 'cancelled'], true)) {
                $reqStatus = 'rescheduled';
            }
            $updateData = [
                'title'         => trim((string) $post['title']),
                'description'   => trim((string) ($post['description'] ?? '')),
                'reminder_date' => $post['reminder_date'],
                'reminder_time' => $time !== '' ? $time : null,
                'priority'      => $this->normalizePriority($post['priority'] ?? null, (string) $reminder['priority']),
                'assigned_to'   => $assignedTo > 0 ? $assignedTo : null,
                'status'        => $this->resolveStatus($reqStatus, $assignedTo, $justAllocated),
            ];
        } else {
            $updateData = array_intersect_key($post, array_flip(['title', 'description', 'reminder_date', 'reminder_time', 'priority', 'assigned_to', 'status', 'is_notified']));
            if (array_key_exists('assigned_to', $updateData)) {
                $assignedTo = (int) $updateData['assigned_to'];
                if ($err = $this->assigneeError($assignedTo, (int) ($reminder['assigned_to'] ?? 0))) {
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $err]);
                    }
                    return redirect()->back()->with('error', $err);
                }
                $updateData['assigned_to'] = $assignedTo > 0 ? $assignedTo : null;
            }
            if (isset($updateData['priority'])) {
                $updateData['priority'] = $this->normalizePriority((string) $updateData['priority'], (string) $reminder['priority']);
            }
            if (isset($updateData['status'])) {
                $effAssignee = array_key_exists('assigned_to', $updateData)
                    ? (int) ($updateData['assigned_to'] ?? 0)
                    : (int) ($reminder['assigned_to'] ?? 0);
                $updateData['status'] = $this->resolveStatus((string) $updateData['status'], $effAssignee);
            }
        }
        $this->applyNotifyReset($reminder, $updateData);

        $tracked = [
            'title'         => 'Title',
            'description'   => 'Description',
            'reminder_date' => 'Date',
            'reminder_time' => 'Time',
            'priority'      => 'Priority',
            'assigned_to'   => 'Assigned To',
            'status'        => 'Status',
        ];
        $changes = [];
        $oldVals = [];
        $newVals = [];
        foreach ($tracked as $field => $label) {
            if (!array_key_exists($field, $updateData)) {
                continue;
            }
            $oldV = (string) ($reminder[$field] ?? '');
            $newV = (string) ($updateData[$field] ?? '');
            if ($field === 'reminder_time') {
                $oldV = substr($oldV, 0, 5);
                $newV = substr($newV, 0, 5);
            }
            if ($oldV !== $newV) {
                if ($field === 'assigned_to') {
                    $oldLabel = $this->employeeName($oldV !== '' ? (int) $oldV : null);
                    $newLabel = $this->employeeName($newV !== '' ? (int) $newV : null);
                    $oldVals[$field] = $oldLabel;
                    $newVals[$field] = $newLabel;
                    $changes[] = $label . ': "' . $oldLabel . '" → "' . $newLabel . '"';
                } elseif ($field === 'status') {
                    $oldLabel = self::statusLabel($oldV);
                    $newLabel = self::statusLabel($newV);
                    $oldVals[$field] = $oldLabel;
                    $newVals[$field] = $newLabel;
                    $changes[] = $label . ': "' . $oldLabel . '" → "' . $newLabel . '"';
                } else {
                    $oldVals[$field] = $oldV;
                    $newVals[$field] = $newV;
                    $changes[] = $label . ': "' . ($oldV !== '' ? $oldV : '-') . '" → "' . ($newV !== '' ? $newV : '-') . '"';
                }
            }
        }

        if ($this->reminderModel->update($id, $updateData)) {
            $action = 'updated';
            if (isset($newVals['status'])) {
                if ($newVals['status'] === 'Completed') {
                    $action = 'completed';
                    $completeNote = trim((string) ($post['complete_note'] ?? ''));
                    if ($completeNote !== '') {
                        $changes[] = 'Remarks: ' . $completeNote;
                    }
                } elseif ($newVals['status'] === 'Cancelled') {
                    $action = 'cancelled';
                    $cancelReason = trim((string) ($post['cancel_reason'] ?? ''));
                    if ($cancelReason !== '') {
                        $changes[] = 'Reason: ' . $cancelReason;
                    }
                } else {
                    $action = 'reopened';
                }
            } elseif (isset($newVals['assigned_to']) && count($changes) === 1) {
                $action = 'reassigned';
            }
            if (!empty($changes)) {
                $this->logHistory(
                    $id,
                    (string) ($updateData['title'] ?? $reminder['title']),
                    $action,
                    implode('; ', $changes),
                    $oldVals,
                    $newVals
                );
            }

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'message' => 'Reminder updated successfully']);
            }
            return redirect()->to(site_url('calendar'))->with('success', 'Task / Reminder updated successfully.');
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to update']);
        }
        return redirect()->back()->withInput()->with('error', 'Failed to update task.');
    }

    /**
     * Delete reminder and log history
     */
    public function delete($id)
    {
        $id       = (int) $id;
        $reminder = $this->reminderModel->find($id);
        if (!$reminder) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Reminder not found']);
            }
            return redirect()->to(site_url('calendar'))->with('error', 'Task / Reminder not found.');
        }

        if ($this->reminderModel->delete($id)) {
            $this->logHistory(
                $id,
                (string) $reminder['title'],
                'deleted',
                'Deleted task scheduled for ' . date('d M Y', strtotime($reminder['reminder_date'])),
                $reminder,
                null
            );

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => true, 'message' => 'Reminder deleted successfully']);
            }
            return redirect()->to(site_url('calendar'))->with('success', 'Task / Reminder deleted.');
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to delete']);
        }
        return redirect()->to(site_url('calendar'))->with('error', 'Failed to delete task.');
    }

    /**
     * Check for due reminders and create notifications
     */
    public function checkReminders()
    {
        $result = \App\Libraries\CalendarReminderNotifier::run();
        return $this->response->setJSON([
            'success' => true,
            'count'   => $result['notified'],
            'due'     => $result['due'],
            'skipped' => $result['skipped'],
            'failed'  => $result['failed'],
        ]);
    }
}
