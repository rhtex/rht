<?php

namespace App\Models;

use CodeIgniter\Model;

class CalendarReminderHistoryModel extends Model
{
    protected $table            = 'calendar_reminder_history';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'reminder_id',
        'reminder_title',
        'action',
        'summary',
        'old_values',
        'new_values',
        'changed_by',
        'changed_by_name',
        'created_at',
    ];
}
