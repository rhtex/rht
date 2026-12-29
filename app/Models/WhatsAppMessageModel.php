<?php

namespace App\Models;

use CodeIgniter\Model;

class WhatsAppMessageModel extends Model
{
    protected $table            = 'whatsapp_messages';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'wa_message_id',
        'contact_phone',
        'contact_name',
        'direction',
        'message_type',
        'body',
        'media_url',
        'status',
        'error_message',
        'is_read',
        'related_type',
        'related_id',
        'meta_payload',
        'message_timestamp',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected static ?bool $hasTable = null;

    public function tableReady(): bool
    {
        if (self::$hasTable === null) {
            self::$hasTable = $this->db->tableExists($this->table);
            if (!self::$hasTable) {
                $this->ensureTable();
                self::$hasTable = $this->db->tableExists($this->table);
            }
        }
        return self::$hasTable;
    }

    /**
     * Auto-create whatsapp_messages table on shared hosting where CLI migrate is unavailable.
     */
    public function ensureTable(): void
    {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `wa_message_id` VARCHAR(191) NULL DEFAULT NULL,
                `contact_phone` VARCHAR(30) NOT NULL,
                `contact_name` VARCHAR(150) NULL DEFAULT NULL,
                `direction` ENUM('inbound','outbound') NOT NULL DEFAULT 'outbound',
                `message_type` VARCHAR(30) NOT NULL DEFAULT 'text',
                `body` TEXT NULL,
                `media_url` VARCHAR(255) NULL DEFAULT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'sent',
                `error_message` TEXT NULL,
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `related_type` VARCHAR(40) NULL DEFAULT NULL,
                `related_id` INT UNSIGNED NULL DEFAULT NULL,
                `meta_payload` LONGTEXT NULL,
                `message_timestamp` DATETIME NULL DEFAULT NULL,
                `created_by` INT UNSIGNED NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_wa_contact_phone` (`contact_phone`),
                KEY `idx_wa_message_id` (`wa_message_id`),
                KEY `idx_wa_message_timestamp` (`message_timestamp`),
                KEY `idx_wa_direction_read` (`direction`, `is_read`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            $this->db->query($sql);
        } catch (\Throwable $e) {
            log_message('error', 'WhatsAppMessageModel::ensureTable failed: ' . $e->getMessage());
        }
    }

    /**
     * Safely insert a message log record (idempotent on wa_message_id when present).
     */
    public function logMessage(array $data): bool
    {
        if (!$this->tableReady()) {
            return false;
        }

        $waId = trim((string) ($data['wa_message_id'] ?? ''));
        if ($waId !== '') {
            $existing = $this->where('wa_message_id', $waId)->first();
            if ($existing) {
                return true;
            }
            $data['wa_message_id'] = $waId;
        } else {
            $data['wa_message_id'] = null;
        }

        if (empty($data['message_timestamp'])) {
            $data['message_timestamp'] = date('Y-m-d H:i:s');
        }

        try {
            return (bool) $this->insert($data);
        } catch (\Throwable $e) {
            log_message('error', 'WhatsAppMessageModel::logMessage failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update message delivery/read status from Meta webhook callback.
     */
    public function updateStatusByWaId(string $waMessageId, string $status, ?string $errorMessage = null): bool
    {
        if (!$this->tableReady() || trim($waMessageId) === '') {
            return false;
        }

        $existing = $this->where('wa_message_id', trim($waMessageId))->first();
        if (!$existing) {
            return false;
        }

        // Prevent backwards status regression (e.g. read -> delivered)
        $rank = ['queued' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4, 'failed' => 5];
        $curRank = $rank[strtolower((string) ($existing['status'] ?? ''))] ?? 0;
        $newRank = $rank[strtolower($status)] ?? 0;
        if ($newRank > 0 && $curRank > 0 && $newRank < $curRank && strtolower($status) !== 'failed') {
            return true;
        }

        $update = ['status' => strtolower($status)];
        if ($errorMessage !== null && $errorMessage !== '') {
            $update['error_message'] = $errorMessage;
        }

        return (bool) $this->update($existing['id'], $update);
    }

    /**
     * Get grouped conversation list (latest message + unread count per phone).
     */
    public function getConversations(?string $search = null, int $limit = 100): array
    {
        if (!$this->tableReady()) {
            return [];
        }

        $builder = $this->db->table($this->table . ' m')
            ->select('m.contact_phone,
                      MAX(m.id) as last_id,
                      SUM(CASE WHEN m.direction = "inbound" AND m.is_read = 0 THEN 1 ELSE 0 END) as unread_count,
                      COUNT(*) as total_messages')
            ->groupBy('m.contact_phone')
            ->orderBy('last_id', 'DESC')
            ->limit(max(1, min(300, $limit)));

        $search = trim((string) $search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('m.contact_phone', $search)
                ->orLike('m.contact_name', $search)
                ->orLike('m.body', $search)
                ->groupEnd();
        }

        $groups = $builder->get()->getResultArray();
        if (empty($groups)) {
            return [];
        }

        $lastIds = array_column($groups, 'last_id');
        $lastMsgs = $this->whereIn('id', $lastIds)->findAll();
        $lastById = [];
        foreach ($lastMsgs as $lm) {
            $lastById[(int) $lm['id']] = $lm;
        }

        $result = [];
        foreach ($groups as $g) {
            $last = $lastById[(int) $g['last_id']] ?? null;
            if (!$last) {
                continue;
            }
            $name = trim((string) ($last['contact_name'] ?? ''));
            if ($name === '') {
                $name = $this->resolveContactName((string) $g['contact_phone']) ?: ('+' . $g['contact_phone']);
            }
            $result[] = [
                'contact_phone'     => $g['contact_phone'],
                'contact_name'      => $name,
                'last_body'         => (string) ($last['body'] ?? ''),
                'last_type'         => (string) ($last['message_type'] ?? 'text'),
                'last_direction'    => (string) ($last['direction'] ?? 'outbound'),
                'last_status'       => (string) ($last['status'] ?? ''),
                'last_timestamp'    => (string) ($last['message_timestamp'] ?? $last['created_at'] ?? ''),
                'unread_count'      => (int) ($g['unread_count'] ?? 0),
                'total_messages'    => (int) ($g['total_messages'] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * Fetch chronological message thread for a specific phone number.
     */
    public function getMessagesForPhone(string $phone, int $limit = 200): array
    {
        if (!$this->tableReady()) {
            return [];
        }

        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if ($cleanPhone === '') {
            return [];
        }

        $rows = $this->where('contact_phone', $cleanPhone)
            ->orderBy('id', 'DESC')
            ->limit(max(1, min(500, $limit)))
            ->findAll();

        return array_reverse($rows);
    }

    /**
     * Mark all inbound messages for a phone number as read.
     */
    public function markConversationRead(string $phone): void
    {
        if (!$this->tableReady()) {
            return;
        }
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if ($cleanPhone === '') {
            return;
        }

        $this->db->table($this->table)
            ->where('contact_phone', $cleanPhone)
            ->where('direction', 'inbound')
            ->where('is_read', 0)
            ->update(['is_read' => 1]);
    }

    /**
     * Total unread inbound WhatsApp messages across all conversations.
     */
    public function getUnreadCount(): int
    {
        if (!$this->tableReady()) {
            return 0;
        }

        return (int) $this->db->table($this->table)
            ->where('direction', 'inbound')
            ->where('is_read', 0)
            ->countAllResults();
    }

    /**
     * Attempt to match a 10-digit suffix against Customers or Vendors for a friendly display name.
     */
    public function resolveContactName(string $e164Phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $e164Phone);
        if (strlen($digits) < 10) {
            return null;
        }
        $last10 = substr($digits, -10);

        if ($this->db->tableExists('customers')) {
            $cust = $this->db->table('customers')
                ->select('name')
                ->groupStart()
                    ->like('whatsapp_number', $last10, 'before')
                    ->orLike('phone', $last10, 'before')
                ->groupEnd()
                ->get(1)
                ->getRowArray();
            if (!empty($cust['name'])) {
                return (string) $cust['name'];
            }
        }

        if ($this->db->tableExists('vendors')) {
            $vend = $this->db->table('vendors')
                ->select('name')
                ->groupStart()
                    ->like('whatsapp_number', $last10, 'before')
                    ->orLike('phone', $last10, 'before')
                ->groupEnd()
                ->get(1)
                ->getRowArray();
            if (!empty($vend['name'])) {
                return (string) $vend['name'];
            }
        }

        return null;
    }
}
