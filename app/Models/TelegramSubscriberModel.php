<?php

namespace App\Models;

use App\Libraries\TelegramService;
use CodeIgniter\Model;

class TelegramSubscriberModel extends Model
{
    protected $table            = 'telegram_subscribers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'chat_id',
        'first_name',
        'last_name',
        'username',
        'chat_type',
        'last_message',
        'last_seen_at',
    ];
    protected $useTimestamps = true;

    /**
     * Sync recent /start and incoming messages from Telegram getUpdates into telegram_subscribers,
     * and return all stored subscribers with their linked vendor info.
     */
    public function syncFromBot(string $botToken): array
    {
        $syncError = null;
        $syncedCount = 0;

        if (trim($botToken) !== '') {
            $res = TelegramService::getUpdates($botToken, 100);
            if (!empty($res['ok']) && is_array($res['result'] ?? null)) {
                foreach ($res['result'] as $update) {
                    $msg = $update['message']
                        ?? ($update['edited_message'] ?? ($update['my_chat_member'] ?? null));
                    if (empty($msg['chat']['id'])) {
                        continue;
                    }

                    $chat     = $msg['chat'];
                    $from     = $msg['from'] ?? [];
                    $chatId   = (string) $chat['id'];
                    $unixDate = (int) ($msg['date'] ?? time());
                    $seenAt   = date('Y-m-d H:i:s', $unixDate > 0 ? $unixDate : time());

                    $data = [
                        'chat_id'      => $chatId,
                        'first_name'   => trim((string) ($chat['first_name'] ?? ($from['first_name'] ?? ($chat['title'] ?? '')))),
                        'last_name'    => trim((string) ($chat['last_name'] ?? ($from['last_name'] ?? ''))),
                        'username'     => trim((string) ($chat['username'] ?? ($from['username'] ?? ''))),
                        'chat_type'    => (string) ($chat['type'] ?? 'private'),
                        'last_message' => mb_substr(trim((string) ($msg['text'] ?? '')), 0, 255),
                        'last_seen_at' => $seenAt,
                    ];

                    $existing = $this->where('chat_id', $chatId)->first();
                    if ($existing) {
                        $this->update($existing['id'], $data);
                    } else {
                        $this->insert($data);
                    }
                    $syncedCount++;
                }
            } else {
                $syncError = $res['error'] ?? 'Failed to fetch updates from Telegram.';
            }
        }

        return [
            'ok'          => $syncError === null,
            'error'       => $syncError,
            'synced'      => $syncedCount,
            'subscribers' => $this->getAllWithVendor(),
        ];
    }

    /**
     * Return all stored Telegram subscribers joined with any matching vendor, customer, or employee.
     */
    public function getAllWithVendor(): array
    {
        return $this->db->table('telegram_subscribers ts')
            ->select("ts.*, v.id AS vendor_id, v.name AS vendor_name, c.id AS customer_id, c.name AS customer_name, e.id AS employee_id, TRIM(CONCAT(COALESCE(e.first_name, ''), ' ', COALESCE(e.last_name, ''))) AS employee_name")
            ->join('vendors v', 'v.telegram_chat_id = ts.chat_id', 'left')
            ->join('customers c', 'c.telegram_chat_id = ts.chat_id', 'left')
            ->join('employees e', 'e.telegram_chat_id = ts.chat_id', 'left')
            ->orderBy('ts.last_seen_at', 'DESC')
            ->orderBy('ts.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}
