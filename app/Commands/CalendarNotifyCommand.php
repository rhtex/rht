<?php

namespace App\Commands;

use App\Libraries\CalendarReminderNotifier;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CalendarNotifyCommand extends BaseCommand
{
    protected $group       = 'Calendar';
    protected $name        = 'calendar:notify';
    protected $description = 'Send due task reminders to assigned employees via Telegram.';
    protected $usage       = 'calendar:notify';

    public function run(array $params)
    {
        $r = CalendarReminderNotifier::run();

        if ($r['disabled']) {
            CLI::write($r['disabled'], 'yellow');
            return;
        }

        CLI::write("Checked: {$r['checked']} | Sent: {$r['sent']} | Skipped (no assignee/chat id): {$r['skipped']} | Failed: {$r['failed']}", $r['failed'] ? 'red' : 'green');
        foreach ($r['errors'] as $err) {
            CLI::error($err);
        }
    }
}
