<?php

namespace App\Models;

use CodeIgniter\Model;

class CalendarReminderModel extends Model
{
    protected $table            = 'calendar_reminders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'title', 'description', 'reminder_date', 'reminder_time', 'priority', 'assigned_to', 'status', 'is_notified', 'auto_key'
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Current calendar date in IST (Asia/Kolkata) so "today" matches Indian business hours
     * even when appTimezone is UTC.
     */
    public static function todayDate(): string
    {
        try {
            return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
        } catch (\Throwable $e) {
            return date('Y-m-d');
        }
    }

    /**
     * Active reminders that are due now (date reached and, for today, time reached)
     * and have not been notified yet.
     */
    public function getDueReminders()
    {
        $today = self::todayDate();
        $rows = $this->where('reminder_date <=', $today)
                    ->groupStart()
                        ->where('status IS NULL', null, false)
                        ->orWhereNotIn('status', ['completed', 'cancelled', 'rescheduled'])
                    ->groupEnd()
                    ->where('is_notified', 0)
                    ->findAll();

        $now   = date('H:i:s');
        return array_values(array_filter($rows, static function ($r) use ($today, $now) {
            if ($r['reminder_date'] < $today) {
                return true;
            }
            return empty($r['reminder_time']) || (string) $r['reminder_time'] <= $now;
        }));
    }

    /**
     * Ensure calendar_reminders.assigned_to, status values, and calendar_reminder_history exist
     * (prevents SQL errors if migrations haven't been run on a newly deployed server).
     */
    public static function ensureSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $db = \Config\Database::connect();
        if (!$db->tableExists('calendar_reminders')) {
            return;
        }

        if (!$db->fieldExists('assigned_to', 'calendar_reminders')) {
            try {
                $db->query("ALTER TABLE `calendar_reminders` ADD COLUMN `assigned_to` INT(11) UNSIGNED NULL AFTER `priority`");
                $db->query("CREATE INDEX `idx_calendar_reminders_assigned_to` ON `calendar_reminders` (`assigned_to`)");
            } catch (\Throwable $e) {
                log_message('warning', 'CalendarReminderModel::ensureSchema assigned_to: ' . $e->getMessage());
            }
        }

        if (!$db->fieldExists('auto_key', 'calendar_reminders')) {
            try {
                $db->query("ALTER TABLE `calendar_reminders` ADD COLUMN `auto_key` VARCHAR(80) NULL");
                $db->query("CREATE UNIQUE INDEX `uq_calendar_reminders_auto_key` ON `calendar_reminders` (`auto_key`)");
            } catch (\Throwable $e) {
                log_message('warning', 'CalendarReminderModel::ensureSchema auto_key: ' . $e->getMessage());
            }
        }

        if (!$db->tableExists('calendar_reminder_history')) {
            $db->query("CREATE TABLE IF NOT EXISTS `calendar_reminder_history` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `reminder_id` INT(11) UNSIGNED NOT NULL,
                `reminder_title` VARCHAR(150) NULL,
                `action` VARCHAR(30) NOT NULL,
                `summary` TEXT NULL,
                `old_values` TEXT NULL,
                `new_values` TEXT NULL,
                `changed_by` INT(11) UNSIGNED NULL,
                `changed_by_name` VARCHAR(120) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `reminder_id` (`reminder_id`),
                KEY `created_at` (`created_at`)
            ) DEFAULT CHARSET=utf8mb4");
        }
    }

    /**
     * Automatically create recurring monthly compliance tasks in calendar_reminders:
     *  - 1st of every month: "Prepare GST Reports"
     *  - 5th of every month: "GSTR-3B Bought Note Preparation"
     *
     * Idempotent & self-healing (no external cron required): runs once per day on any
     * authenticated page load or calendar visit, and never duplicates or re-creates a
     * task that was already generated for that month (even if completed/cancelled/deleted).
     */
    public static function ensureMonthlyRecurringTasks(bool $force = false): int
    {
        static $ranThisRequest = false;
        if ($ranThisRequest && !$force) {
            return 0;
        }
        $ranThisRequest = true;

        $today    = self::todayDate();
        $flagFile = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'calendar_monthly_tasks_' . $today . '.flag';
        if (!$force && is_file($flagFile)) {
            return 0;
        }

        self::ensureSchema();
        $db = \Config\Database::connect();
        if (!$db->tableExists('calendar_reminders')) {
            return 0;
        }

        $yearMonth    = substr($today, 0, 7);
        $prevMonthLbl = date('F Y', strtotime($yearMonth . '-01 -1 month'));
        $schedules    = [
            [
                'day'         => 1,
                'auto_key'    => 'monthly_gst_reports_' . $yearMonth,
                'title'       => 'Prepare GST Reports',
                'description' => 'Monthly task: Prepare GST Reports for ' . $prevMonthLbl . '.',
                'priority'    => 'high',
            ],
            [
                'day'         => 5,
                'auto_key'    => 'monthly_gstr3b_bought_note_' . $yearMonth,
                'title'       => 'GSTR-3B Bought Note Preparation',
                'description' => 'Monthly task: Prepare GSTR-3B Bought Note for ' . $prevMonthLbl . '.',
                'priority'    => 'high',
            ],
        ];

        $created = 0;
        $now     = date('Y-m-d H:i:s');
        $hasHist = $db->tableExists('calendar_reminder_history');

        foreach ($schedules as $task) {
            $scheduledDate = sprintf('%s-%02d', $yearMonth, $task['day']);
            if ($today < $scheduledDate) {
                continue;
            }

            $autoKey = $task['auto_key'];

            // 1. Skip if already present in calendar_reminders
            $exists = $db->table('calendar_reminders')
                ->select('id')
                ->where('auto_key', $autoKey)
                ->get()
                ->getRowArray();
            if ($exists) {
                continue;
            }

            // 2. Skip if previously auto-created for this month (e.g. user deleted it)
            if ($hasHist) {
                $wasCreated = $db->table('calendar_reminder_history')
                    ->select('id')
                    ->where('action', 'auto_created')
                    ->like('new_values', '"auto_key":"' . $autoKey . '"')
                    ->get()
                    ->getRowArray();
                if ($wasCreated) {
                    continue;
                }
            }

            $row = [
                'title'         => $task['title'],
                'description'   => $task['description'],
                'reminder_date' => $scheduledDate,
                'reminder_time' => '09:00:00',
                'priority'      => $task['priority'],
                'assigned_to'   => null,
                'status'        => 'new',
                'is_notified'   => 0,
                'auto_key'      => $autoKey,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];

            try {
                $db->table('calendar_reminders')->insert($row);
                $newId = (int) $db->insertID();
                $created++;

                if ($hasHist && $newId > 0) {
                    $db->table('calendar_reminder_history')->insert([
                        'reminder_id'     => $newId,
                        'reminder_title'  => mb_substr($task['title'], 0, 150),
                        'action'          => 'auto_created',
                        'summary'         => 'Automatically scheduled monthly task for ' . date('d M Y', strtotime($scheduledDate)),
                        'old_values'      => null,
                        'new_values'      => json_encode([
                            'auto_key'      => $autoKey,
                            'reminder_date' => $scheduledDate,
                            'priority'      => $task['priority'],
                            'status'        => 'new',
                        ]),
                        'changed_by'      => null,
                        'changed_by_name' => 'System (Auto)',
                        'created_at'      => $now,
                    ]);
                }
            } catch (\Throwable $e) {
                // Unique index on auto_key safely absorbs any race condition
                log_message('info', 'CalendarReminderModel::ensureMonthlyRecurringTasks skipped duplicate ' . $autoKey . ': ' . $e->getMessage());
            }
        }

        // Write daily flag file (and clean up older flags)
        $cacheDir = dirname($flagFile);
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            @file_put_contents($flagFile, $now);
            foreach (glob($cacheDir . DIRECTORY_SEPARATOR . 'calendar_monthly_tasks_*.flag') ?: [] as $oldFlag) {
                if ($oldFlag !== $flagFile) {
                    @unlink($oldFlag);
                }
            }
        }

        return $created;
    }

    /**
     * Get all uncompleted tasks/reminders for current and past days (for header & notifications page).
     */
    public function getPendingNotifications(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        self::ensureSchema();
        self::ensureMonthlyRecurringTasks();
        try {
            \App\Libraries\CarrierTrackingSyncService::runScheduledIfDue();
        } catch (\Throwable $e) {
            log_message('warning', 'CarrierTrackingSyncService::runScheduledIfDue error: ' . $e->getMessage());
        }
        $db = \Config\Database::connect();
        if (!$db->tableExists('calendar_reminders')) {
            return $cached = [];
        }

        $today = self::todayDate();
        $cached = $db->table('calendar_reminders r')
            ->select("r.*, TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS assigned_name", false)
            ->join('employees e', 'e.id = r.assigned_to', 'left')
            ->where('r.reminder_date <=', $today)
            ->groupStart()
                ->where('r.status IS NULL', null, false)
                ->orWhereNotIn('r.status', ['completed', 'cancelled', 'rescheduled'])
            ->groupEnd()
            ->orderBy('r.reminder_date', 'ASC')
            ->orderBy('r.reminder_time', 'ASC')
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();

        return $cached;
    }

    /**
     * Count of open tasks due today or on previous days (new, yet_to_assign/unassigned,
     * in_progress, or any non-closed status) for the sidebar Calendar & Tasks badge.
     * Excludes future dates, rescheduled, completed, and cancelled tasks.
     */
    public function getSidebarPendingTaskCount(): int
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        self::ensureSchema();
        self::ensureMonthlyRecurringTasks();
        try {
            \App\Libraries\CarrierTrackingSyncService::runScheduledIfDue();
        } catch (\Throwable $e) {
            log_message('warning', 'CarrierTrackingSyncService::runScheduledIfDue error: ' . $e->getMessage());
        }
        $db = \Config\Database::connect();
        if (!$db->tableExists('calendar_reminders')) {
            return $cached = 0;
        }

        $today = self::todayDate();
        $cached = (int) $db->table('calendar_reminders')
            ->where('reminder_date <=', $today)
            ->groupStart()
                ->where('status IS NULL', null, false)
                ->orWhereNotIn('status', ['completed', 'cancelled', 'rescheduled'])
            ->groupEnd()
            ->countAllResults();

        return $cached;
    }

    /**
     * Get all reminders for a date range (for FullCalendar)
     */
    public function getRemindersForCalendar($start, $end)
    {
        return $this->where('reminder_date >=', $start)
                    ->where('reminder_date <=', $end)
                    ->findAll();
    }
}
