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
        $created = \App\Models\CalendarReminderModel::ensureMonthlyRecurringTasks(true);

        return [
            'checked'  => $created,
            'sent'     => 0,
            'notified' => 0,
            'due'      => 0,
            'skipped'  => 0,
            'failed'   => 0,
            'created'  => $created,
            'errors'   => [],
            'disabled' => null,
        ];
    }
}
