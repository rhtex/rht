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

    /**
     * Show calendar view
     */
    public function index()
    {
        $data = [
            'title'     => 'Calendar & Tasks',
            'reminders' => $this->reminderModel->orderBy('reminder_date', 'ASC')->findAll(),
        ];

        return view('calendar/index', $data);
    }

    /**
     * Dedicated Create Task / Reminder page
     */
    public function create()
    {
        return view('calendar/form', [
            'title'    => 'Create Task / Reminder',
            'reminder' => null,
            'history'  => [],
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
            'title'    => 'Edit Task / Reminder',
            'reminder' => $reminder,
            'history'  => $history,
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
        $start = $this->request->getGet('start');
        $end   = $this->request->getGet('end');

        $reminders = $this->reminderModel->getRemindersForCalendar($start, $end);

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
            }

            $events[] = [
                'id'          => $reminder['id'],
                'title'       => $reminder['title'],
                'start'       => $reminder['reminder_date'] . ($reminder['reminder_time'] ? 'T' . $reminder['reminder_time'] : ''),
                'description' => $reminder['description'],
                'color'       => $color,
                'status'      => $reminder['status'],
                'priority'    => $reminder['priority'],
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

        $time = trim((string) $this->request->getPost('reminder_time'));
        $data = [
            'title'         => trim((string) $this->request->getPost('title')),
            'description'   => trim((string) $this->request->getPost('description')),
            'reminder_date' => $this->request->getPost('reminder_date'),
            'reminder_time' => $time !== '' ? $time : null,
            'priority'      => $this->request->getPost('priority') ?: 'medium',
            'status'        => $this->request->getPost('status') ?: 'pending',
        ];

        if ($this->reminderModel->save($data)) {
            $newId = (int) $this->reminderModel->getInsertID();
            $this->logHistory(
                $newId,
                $data['title'],
                'created',
                'Created task for ' . date('d M Y', strtotime($data['reminder_date'])) . ' (' . ucfirst($data['priority']) . ' priority)',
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
            $time = trim((string) ($post['reminder_time'] ?? ''));
            $updateData = [
                'title'         => trim((string) $post['title']),
                'description'   => trim((string) ($post['description'] ?? '')),
                'reminder_date' => $post['reminder_date'],
                'reminder_time' => $time !== '' ? $time : null,
                'priority'      => $post['priority'] ?? $reminder['priority'],
                'status'        => $post['status'] ?? $reminder['status'],
            ];
        } else {
            $updateData = array_intersect_key($post, array_flip(['title', 'description', 'reminder_date', 'reminder_time', 'priority', 'status', 'is_notified']));
        }

        $tracked = [
            'title'         => 'Title',
            'description'   => 'Description',
            'reminder_date' => 'Date',
            'reminder_time' => 'Time',
            'priority'      => 'Priority',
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
                $oldVals[$field] = $oldV;
                $newVals[$field] = $newV;
                $changes[] = $label . ': "' . ($oldV !== '' ? $oldV : '-') . '" → "' . ($newV !== '' ? $newV : '-') . '"';
            }
        }

        if ($this->reminderModel->update($id, $updateData)) {
            $action = 'updated';
            if (isset($newVals['status'])) {
                $action = $newVals['status'] === 'completed' ? 'completed' : 'reopened';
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
        $dueReminders = $this->reminderModel->getDueReminders();

        if (empty($dueReminders)) {
            return $this->response->setJSON(['success' => true, 'count' => 0]);
        }

        $notifiedCount = 0;
        foreach ($dueReminders as $reminder) {
            $this->reminderModel->update($reminder['id'], ['is_notified' => 1]);
            $notifiedCount++;
        }

        return $this->response->setJSON(['success' => true, 'count' => $notifiedCount]);
    }
}
