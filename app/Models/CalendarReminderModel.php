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
        'title', 'description', 'reminder_date', 'reminder_time', 'priority', 'assigned_to', 'status', 'is_notified'
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Get reminders due today that haven't been notified yet
     */
    /**
     * Active reminders that are due now (date reached and, for today, time reached)
     * and have not been notified yet.
     */
    public function getDueReminders()
    {
        $rows = $this->where('reminder_date <=', date('Y-m-d'))
                    ->whereIn('status', ['new', 'yet_to_assign', 'in_progress', 'rescheduled'])
                    ->where('is_notified', 0)
                    ->findAll();

        $today = date('Y-m-d');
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
            $db->query("ALTER TABLE `calendar_reminders` ADD COLUMN `assigned_to` INT(11) UNSIGNED NULL AFTER `priority`");
            $db->query("CREATE INDEX `idx_calendar_reminders_assigned_to` ON `calendar_reminders` (`assigned_to`)");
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
     * Get all uncompleted tasks/reminders for current and past days (for header & notifications page).
     */
    public function getPendingNotifications(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        self::ensureSchema();
        $db = \Config\Database::connect();
        if (!$db->tableExists('calendar_reminders')) {
            return $cached = [];
        }

        $cached = $db->table('calendar_reminders r')
            ->select("r.*, TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS assigned_name", false)
            ->join('employees e', 'e.id = r.assigned_to', 'left')
            ->where('r.reminder_date <=', date('Y-m-d'))
            ->whereIn('r.status', ['new', 'yet_to_assign', 'in_progress', 'rescheduled'])
            ->orderBy('r.reminder_date', 'ASC')
            ->orderBy('r.reminder_time', 'ASC')
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();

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
