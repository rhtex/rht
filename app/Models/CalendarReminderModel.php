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
     * Get all uncompleted tasks/reminders for current and past days (for header & notifications page).
     */
    public function getPendingNotifications(): array
    {
        return \Config\Database::connect()->table('calendar_reminders r')
            ->select("r.*, TRIM(CONCAT(e.first_name, ' ', e.last_name)) AS assigned_name", false)
            ->join('employees e', 'e.id = r.assigned_to', 'left')
            ->where('r.reminder_date <=', date('Y-m-d'))
            ->whereIn('r.status', ['new', 'yet_to_assign', 'in_progress', 'rescheduled'])
            ->orderBy('r.reminder_date', 'ASC')
            ->orderBy('r.reminder_time', 'ASC')
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();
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
