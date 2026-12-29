<?php

namespace App\Libraries;

/**
 * Legacy stub kept so any existing cron calling `php spark calendar:notify` exits cleanly
 * after Telegram messaging was removed from the application.
 */
class CalendarReminderNotifier
{
    /**
     * @return array{checked:int, sent:int, skipped:int, failed:int, errors:string[], disabled:?string}
     */
    public static function run(): array
    {
        return [
            'checked'  => 0,
            'sent'     => 0,
            'skipped'  => 0,
            'failed'   => 0,
            'errors'   => [],
            'disabled' => 'Telegram notifications have been removed.',
        ];
    }
}
