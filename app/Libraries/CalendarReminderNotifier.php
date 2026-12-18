<?php

namespace App\Libraries;

use App\Models\CalendarReminderHistoryModel;
use App\Models\CalendarReminderModel;

/**
 * Sends due task reminders to the assigned employee via Telegram.
 *
 * A reminder is only marked as notified when a message was really delivered.
 * Tasks without an assignee (or whose employee has no Telegram chat id) stay
 * un-notified so they are picked up automatically once that is fixed.
 */
class CalendarReminderNotifier
{
    /**
     * @return array{checked:int, sent:int, skipped:int, failed:int, errors:string[], disabled:?string}
     */
    public static function run(): array
    {
        $result = ['checked' => 0, 'sent' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => [], 'disabled' => null];

        if (get_setting('telegram_enabled', '1') === '0') {
            $result['disabled'] = 'Telegram notifications are disabled in Settings.';
            return $result;
        }
        $botToken = trim((string) get_setting('telegram_bot_token', ''));
        if ($botToken === '') {
            $result['disabled'] = 'Telegram Bot Token is not configured in Settings.';
            return $result;
        }

        $model   = new CalendarReminderModel();
        $history = new CalendarReminderHistoryModel();
        $db      = \Config\Database::connect();

        $due = $model->getDueReminders();
        foreach ($due as $r) {
            $result['checked']++;

            $empId = (int) ($r['assigned_to'] ?? 0);
            if ($empId <= 0) {
                $result['skipped']++;
                continue;
            }
            $emp = $db->table('employees')
                ->select("telegram_chat_id, TRIM(CONCAT(first_name, ' ', last_name)) AS full_name", false)
                ->where('id', $empId)
                ->get()
                ->getRowArray();
            $chatId = trim((string) ($emp['telegram_chat_id'] ?? ''));
            if (!$emp || $chatId === '') {
                $result['skipped']++;
                continue;
            }

            $when = date('d M Y', strtotime($r['reminder_date']))
                . (!empty($r['reminder_time']) ? ' ' . substr((string) $r['reminder_time'], 0, 5) : '');
            $isOverdue = $r['reminder_date'] < date('Y-m-d');

            $text = ($isOverdue ? '⚠️ <b>Overdue Task</b>' : '🔔 <b>Task Reminder</b>') . "\n"
                . '<b>' . htmlspecialchars((string) $r['title'], ENT_QUOTES, 'UTF-8') . "</b>\n"
                . 'Due: ' . htmlspecialchars($when, ENT_QUOTES, 'UTF-8') . "\n"
                . 'Priority: ' . ucfirst((string) $r['priority']) . "\n";
            if (!empty($r['description'])) {
                $text .= htmlspecialchars(mb_substr((string) $r['description'], 0, 300), ENT_QUOTES, 'UTF-8') . "\n";
            }
            $text .= site_url('calendar/view/' . $r['id']);

            $res = TelegramService::sendMessage($botToken, $chatId, $text, 'HTML');
            if (!empty($res['ok'])) {
                $model->update($r['id'], ['is_notified' => 1]);
                $history->insert([
                    'reminder_id'     => (int) $r['id'],
                    'reminder_title'  => mb_substr((string) $r['title'], 0, 150),
                    'action'          => 'notified',
                    'summary'         => 'Reminder sent to ' . $emp['full_name'] . ' via Telegram',
                    'changed_by_name' => 'System',
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
                $result['sent']++;
            } else {
                $result['failed']++;
                $result['errors'][] = '#' . $r['id'] . ': ' . ($res['error'] ?? 'Unknown error');
            }
        }

        return $result;
    }
}
