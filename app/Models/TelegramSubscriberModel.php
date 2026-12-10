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
     * Return all stored Telegram subscribers with all mapped vendors, customers, and employees per chat_id.
     */
    public function getAllWithVendor(): array
    {
        $subs = $this->orderBy('last_seen_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        if (empty($subs)) {
            return [];
        }

        $vendorsByChat   = [];
        $customersByChat = [];
        $employeesByChat = [];

        $vRows = $this->db->table('vendors')
            ->select('id, name, telegram_chat_id')
            ->where('telegram_chat_id IS NOT NULL', null, false)
            ->where('telegram_chat_id !=', '')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($vRows as $r) {
            $vendorsByChat[trim((string) $r['telegram_chat_id'])][] = ['id' => (int) $r['id'], 'name' => $r['name']];
        }

        $cRows = $this->db->table('customers')
            ->select('id, name, telegram_chat_id')
            ->where('telegram_chat_id IS NOT NULL', null, false)
            ->where('telegram_chat_id !=', '')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($cRows as $r) {
            $customersByChat[trim((string) $r['telegram_chat_id'])][] = ['id' => (int) $r['id'], 'name' => $r['name']];
        }

        $eRows = $this->db->table('employees')
            ->select("id, TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, ''))) AS name, telegram_chat_id")
            ->where('telegram_chat_id IS NOT NULL', null, false)
            ->where('telegram_chat_id !=', '')
            ->orderBy('first_name', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($eRows as $r) {
            $employeesByChat[trim((string) $r['telegram_chat_id'])][] = ['id' => (int) $r['id'], 'name' => $r['name']];
        }

        foreach ($subs as &$s) {
            $cid = trim((string) ($s['chat_id'] ?? ''));
            $mv  = $vendorsByChat[$cid] ?? [];
            $mc  = $customersByChat[$cid] ?? [];
            $me  = $employeesByChat[$cid] ?? [];

            $s['mapped_vendors']   = $mv;
            $s['mapped_customers'] = $mc;
            $s['mapped_employees'] = $me;

            $s['vendor_id']     = $mv[0]['id'] ?? null;
            $s['vendor_name']   = implode(', ', array_column($mv, 'name'));
            $s['customer_id']   = $mc[0]['id'] ?? null;
            $s['customer_name'] = implode(', ', array_column($mc, 'name'));
            $s['employee_id']   = $me[0]['id'] ?? null;
            $s['employee_name'] = implode(', ', array_column($me, 'name'));
        }
        unset($s);

        return $subs;
    }
}
