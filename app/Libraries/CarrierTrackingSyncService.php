<?php

namespace App\Libraries;

use App\Models\CalendarReminderModel;
use App\Models\InvoiceModel;

/**
 * Automatically checks live carrier websites (MSS, AKR Express, A1, India Post) for
 * pending/active shipments every 1 hour from 9:00 AM to 7:00 PM IST (Monday to Saturday),
 * updates invoice delivery_status / doc_status and detailed transit details in DB,
 * and automatically creates a Calendar Task with detailed error info for all failed
 * transports whenever any scheduled fetch fails.
 */
class CarrierTrackingSyncService
{
    /** Scheduled daily IST hours: every hour from 9:00 AM (9) to 7:00 PM (19), Mon–Sat. */
    public const SCHEDULED_HOURS = [9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19];

    /**
     * Self-heal dedicated `carrier_transit_history` table so every transport's transit hops
     * are stored cleanly without duplicates across sync runs.
     */
    public static function ensureTransitHistoryTable(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $ensured = true;

        $db = \Config\Database::connect();
        if (!$db->tableExists('carrier_transit_history')) {
            try {
                $db->query("CREATE TABLE IF NOT EXISTS `carrier_transit_history` (
                    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                    `invoice_id` INT(11) UNSIGNED NOT NULL,
                    `mode` VARCHAR(16) NOT NULL DEFAULT 'parcel',
                    `carrier_name` VARCHAR(120) NULL,
                    `tracking_number` VARCHAR(80) NOT NULL,
                    `event_title` VARCHAR(255) NOT NULL,
                    `event_location` VARCHAR(255) NULL,
                    `event_time` VARCHAR(80) NULL,
                    `event_hash` CHAR(40) NOT NULL,
                    `created_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_carrier_transit_event` (`invoice_id`, `mode`, `event_hash`),
                    KEY `idx_cth_invoice_mode` (`invoice_id`, `mode`)
                ) DEFAULT CHARSET=utf8mb4");
                $db->resetDataCache();
            } catch (\Throwable $e) {
                log_message('warning', 'CarrierTrackingSyncService::ensureTransitHistoryTable: ' . $e->getMessage());
            }
        }
    }

    /**
     * Persist transit timeline events for an invoice (deduplicated via event_hash).
     */
    public static function recordTransitHistory(
        int $invoiceId,
        string $mode,
        string $carrierName,
        string $trackingNumber,
        array $timeline
    ): int {
        if ($invoiceId <= 0 || empty($timeline)) {
            return 0;
        }
        self::ensureTransitHistoryTable();
        $db = \Config\Database::connect();
        if (!$db->tableExists('carrier_transit_history')) {
            return 0;
        }

        $now      = date('Y-m-d H:i:s');
        $inserted = 0;
        foreach ($timeline as $ev) {
            $title = trim((string) ($ev['title'] ?? ''));
            $loc   = trim((string) ($ev['loc'] ?? ''));
            $time  = trim((string) ($ev['time'] ?? ''));
            if ($title === '' && $loc === '') {
                continue;
            }
            $hash = sha1(strtolower($trackingNumber . '|' . $title . '|' . $loc . '|' . $time));
            try {
                $db->query(
                    "INSERT IGNORE INTO `carrier_transit_history`
                     (`invoice_id`, `mode`, `carrier_name`, `tracking_number`, `event_title`, `event_location`, `event_time`, `event_hash`, `created_at`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $invoiceId,
                        $mode === 'doc' ? 'doc' : 'parcel',
                        mb_substr($carrierName, 0, 120),
                        mb_substr($trackingNumber, 0, 80),
                        mb_substr($title, 0, 255),
                        $loc !== '' ? mb_substr($loc, 0, 255) : null,
                        $time !== '' ? mb_substr($time, 0, 80) : null,
                        $hash,
                        $now,
                    ]
                );
                if ($db->affectedRows() > 0) {
                    $inserted++;
                }
            } catch (\Throwable $e) {
                log_message('warning', 'CarrierTrackingSyncService::recordTransitHistory: ' . $e->getMessage());
            }
        }
        return $inserted;
    }

    /**
     * Triggered automatically on page loads (e.g. via CalendarReminderModel) with
     * zero overhead after each hourly slot (9 AM–7 PM IST, Mon–Sat) has run once.
     */
    public static function runScheduledIfDue(): ?array
    {
        static $checkedThisRequest = false;
        if ($checkedThisRequest) {
            return null;
        }
        $checkedThisRequest = true;

        try {
            $nowIst = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata'));
        } catch (\Throwable $e) {
            $nowIst = new \DateTimeImmutable('now');
        }

        // Monday (1) to Saturday (6) only — skip Sunday (7)
        $dayOfWeek = (int) $nowIst->format('N');
        if ($dayOfWeek < 1 || $dayOfWeek > 6) {
            return null;
        }

        $today   = $nowIst->format('Y-m-d');
        $curHour = (int) $nowIst->format('G');

        // Only run during 9:00 AM – 7:59 PM IST (hours 9..19)
        if (!in_array($curHour, self::SCHEDULED_HOURS, true)) {
            return null;
        }
        $dueSlot = $curHour;

        $cacheDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'cache';
        $flagFile = $cacheDir . DIRECTORY_SEPARATOR . "carrier_tracking_sync_{$today}_{$dueSlot}.flag";
        if (is_file($flagFile)) {
            return null;
        }

        // Write flag BEFORE network calls to prevent concurrent requests from double-running
        if (is_dir($cacheDir) && is_writable($cacheDir)) {
            @file_put_contents($flagFile, $nowIst->format('Y-m-d H:i:s'));
            foreach (glob($cacheDir . DIRECTORY_SEPARATOR . 'carrier_tracking_sync_*.flag') ?: [] as $oldFlag) {
                if (!str_contains(basename($oldFlag), $today)) {
                    @unlink($oldFlag);
                }
            }
        }

        return self::syncAllActive($dueSlot);
    }

    /**
     * Sync all active (non-Delivered, non-Cancelled, non-Void) invoices that have
     * a waybill_number and a supported carrier (MSS / AKR Express / A1 Speed Parcel).
     */
    public static function syncAllActive(?int $slotHour = null, int $limit = 30, bool $createTaskOnError = true): array
    {
        $db = \Config\Database::connect();
        if (!$db->tableExists('invoices')) {
            return ['checked' => 0, 'updated' => 0, 'failed' => 0, 'errors' => [], 'task_id' => null];
        }

        // Ensure carrier transit columns exist
        $ensureCols = [
            'booking_mobile'          => 'VARCHAR(20) NULL DEFAULT NULL',
            'receiver_mobile'         => 'VARCHAR(20) NULL DEFAULT NULL',
            'carrier_live_status'     => 'VARCHAR(120) NULL DEFAULT NULL',
            'carrier_transit_details' => 'TEXT NULL DEFAULT NULL',
            'carrier_last_synced_at'  => 'DATETIME NULL DEFAULT NULL',
            'doc_live_status'         => 'VARCHAR(120) NULL DEFAULT NULL',
            'doc_transit_details'     => 'TEXT NULL DEFAULT NULL',
            'doc_last_synced_at'      => 'DATETIME NULL DEFAULT NULL',
        ];
        foreach ($ensureCols as $col => $def) {
            if (!$db->fieldExists($col, 'invoices')) {
                try {
                    $db->query("ALTER TABLE `invoices` ADD COLUMN `{$col}` {$def}");
                } catch (\Throwable $e) {
                    log_message('warning', "CarrierTrackingSyncService ensure {$col}: " . $e->getMessage());
                }
            }
        }

        // Map transport tracking URLs by lowercase name
        $trUrlMap = [];
        if ($db->tableExists('transports') && $db->fieldExists('tracking_url', 'transports')) {
            foreach ($db->table('transports')->select('transport_name, tracking_url')->get()->getResultArray() as $tr) {
                $k = strtolower(trim((string) ($tr['transport_name'] ?? '')));
                if ($k !== '') {
                    $trUrlMap[$k] = trim((string) ($tr['tracking_url'] ?? ''));
                }
            }
        }

        $rows = $db->table('invoices i')
            ->select('i.id, i.invoice_number, i.status, i.customer_id, i.transport_name, i.waybill_number, i.booking_mobile, i.receiver_mobile, i.delivery_status, i.delivered_date, c.name as customer_name, c.phone as customer_phone')
            ->join('customers c', 'c.id = i.customer_id', 'left')
            ->where('i.status !=', 'Void')
            ->where('i.waybill_number IS NOT NULL', null, false)
            ->where('i.waybill_number !=', '')
            ->groupStart()
                ->where('i.delivery_status IS NULL', null, false)
                ->orWhereNotIn('i.delivery_status', ['Delivered', 'Cancelled'])
            ->groupEnd()
            ->orderBy('i.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $companyPhone  = trim((string) get_setting('company_phone', ''));
        $companyMobile = trim((string) get_setting('company_mobile', ''));
        $invoiceModel  = new InvoiceModel();

        $checked = 0;
        $updated = 0;
        $errors  = [];
        $results = [];

        foreach ($rows as $inv) {
            $trName = trim((string) ($inv['transport_name'] ?? ''));
            $lrNum  = trim((string) ($inv['waybill_number'] ?? ''));
            $trUrl  = $trUrlMap[strtolower($trName)] ?? '';

            $isMss = MssTrackingClient::isMssTransport($trName, $trUrl);
            $isAkr = AkrTrackingClient::isAkrTransport($trName, $trUrl);
            $isA1  = A1TrackingClient::isA1Transport($trName, $trUrl);
            $isVrl = VrlTrackingClient::isVrlTransport($trName, $trUrl);
            $isIp  = IndiaPostTrackingClient::isIndiaPost($trName, $trUrl);
            if (!$isMss && !$isAkr && !$isA1 && !$isVrl && !$isIp) {
                continue;
            }

            $checked++;
            if ($isIp) {
                $res = IndiaPostTrackingClient::fetch($lrNum, $trUrl);
            } elseif ($isVrl) {
                $res = VrlTrackingClient::fetch($lrNum);
            } elseif ($isAkr) {
                $res = AkrTrackingClient::fetch($lrNum);
            } else {
                $bm = trim((string) ($inv['booking_mobile'] ?? ''));
                $rm = trim((string) ($inv['receiver_mobile'] ?? ''));
                $cp = trim((string) ($inv['customer_phone'] ?? ''));
                $primary = $bm !== '' ? $bm : ($companyPhone !== '' ? $companyPhone : $companyMobile);
                $fallbacks = array_values(array_filter([$companyPhone, $companyMobile, $rm, $cp], static fn($v) => $v !== ''));
                $res = $isA1
                    ? A1TrackingClient::fetch($lrNum, $primary, $fallbacks)
                    : MssTrackingClient::fetch($trUrl, $lrNum, $primary, $fallbacks);
            }

            try {
                $syncedAt = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $syncedAt = date('Y-m-d H:i:s');
            }

            if (empty($res['success'])) {
                $db->table('invoices')->where('id', (int) $inv['id'])->update(['carrier_last_synced_at' => $syncedAt]);
                $errors[] = [
                    'invoice_id'     => (int) $inv['id'],
                    'invoice_number' => $inv['invoice_number'],
                    'customer_name'  => $inv['customer_name'] ?: '-',
                    'transport_name' => $trName ?: ($isAkr ? 'AKR Express' : 'MSS'),
                    'lr_number'      => $lrNum,
                    'message'        => $res['message'] ?? 'Unknown carrier fetch error.',
                    'debug_log'      => $res['debug_log'] ?? [],
                ];
                continue;
            }

            $newStatus     = (string) ($res['delivery_status'] ?? 'In Transit');
            $deliveredDate = ($newStatus === 'Delivered')
                ? ($res['delivered_date'] ?: ($inv['delivered_date'] ?: date('Y-m-d')))
                : ($inv['delivered_date'] ?? null);

            $transitPayload = [
                'carrier'         => $trName,
                'lr_number'       => $lrNum,
                'raw_status'      => $res['raw_status'] ?? $newStatus,
                'from'            => $res['from'] ?? '',
                'to'              => $res['to'] ?? '',
                'delivery_branch' => $res['delivery_branch'] ?? '',
                'branch_address'  => $res['branch_address'] ?? '',
                'branch_phone'    => $res['branch_phone'] ?? '',
                'steps'           => $res['steps'] ?? [],
                'timeline'        => $res['timeline'] ?? [],
                'details'         => $res['details'] ?? [],
                'summary'         => $res['summary'] ?? '',
                'synced_at'       => $syncedAt,
            ];

            $updateData = [
                'delivery_status'         => $newStatus,
                'delivered_date'          => $deliveredDate,
                'carrier_live_status'     => mb_substr((string) ($res['raw_status'] ?? $newStatus), 0, 120),
                'carrier_transit_details' => json_encode($transitPayload, JSON_UNESCAPED_UNICODE),
                'carrier_last_synced_at'  => $syncedAt,
                'updated_at'              => $syncedAt,
            ];
            if (in_array($newStatus, ['Booked', 'In Transit', 'Delivered'], true) && ($inv['status'] ?? '') === 'Draft') {
                $updateData['status'] = 'Open';
            }

            $db->table('invoices')->where('id', (int) $inv['id'])->update($updateData);
            self::recordTransitHistory((int) $inv['id'], 'parcel', $trName, $lrNum, $res['timeline'] ?? []);

            if ($db->tableExists('invoice_status_history')) {
                $db->table('invoice_status_history')->insert([
                    'invoice_id'  => (int) $inv['id'],
                    'status'      => $newStatus,
                    'description' => (string) ($res['summary'] ?? ('Auto-Synced Status: ' . ($res['raw_status'] ?? $newStatus))),
                    'created_by'  => session('user_id') ?: null,
                    'created_at'  => $syncedAt,
                ]);
            }

            $updated++;
            $results[] = [
                'invoice_number'  => $inv['invoice_number'],
                'transport_name'  => $trName,
                'lr_number'       => $lrNum,
                'delivery_status' => $newStatus,
                'raw_status'      => $res['raw_status'] ?? $newStatus,
            ];
        }

        // Also sync active India Post Document Tracking shipments
        if ($db->fieldExists('doc_tracking_number', 'invoices')) {
            $docRows = $db->table('invoices i')
                ->select('i.id, i.invoice_number, i.doc_courier_name, i.doc_tracking_number, i.doc_status, i.doc_received_date, c.name as customer_name')
                ->join('customers c', 'c.id = i.customer_id', 'left')
                ->where('i.status !=', 'Void')
                ->where('i.doc_tracking_number IS NOT NULL', null, false)
                ->where('i.doc_tracking_number !=', '')
                ->groupStart()
                    ->where('i.doc_status IS NULL', null, false)
                    ->orWhereNotIn('i.doc_status', ['Delivered', 'Returned', 'Not Needed'])
                ->groupEnd()
                ->orderBy('i.id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();

            foreach ($docRows as $docInv) {
                $cName = trim((string) ($docInv['doc_courier_name'] ?? ''));
                $dNum  = trim((string) ($docInv['doc_tracking_number'] ?? ''));
                $cUrl  = $trUrlMap[strtolower($cName)] ?? '';
                if (!IndiaPostTrackingClient::isIndiaPost($cName, $cUrl)) {
                    continue;
                }
                $checked++;
                $res = IndiaPostTrackingClient::fetch($dNum, $cUrl);
                try {
                    $syncedAt = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
                } catch (\Throwable $e) {
                    $syncedAt = date('Y-m-d H:i:s');
                }
                if (empty($res['success'])) {
                    $db->table('invoices')->where('id', (int) $docInv['id'])->update(['doc_last_synced_at' => $syncedAt]);
                    $errors[] = [
                        'invoice_id'     => (int) $docInv['id'],
                        'invoice_number' => $docInv['invoice_number'],
                        'customer_name'  => $docInv['customer_name'] ?: '-',
                        'transport_name' => $cName . ' (Doc)',
                        'lr_number'      => $dNum,
                        'message'        => $res['message'] ?? 'Unknown India Post fetch error.',
                        'debug_log'      => $res['debug_log'] ?? [],
                    ];
                    continue;
                }
                $newDocStatus = (string) ($res['doc_status'] ?? 'Dispatched');
                $recDate      = ($newDocStatus === 'Delivered') ? ($res['delivered_date'] ?: date('Y-m-d')) : ($docInv['doc_received_date'] ?? null);
                $docPayload = [
                    'carrier'         => $cName,
                    'tracking_number' => $dNum,
                    'raw_status'      => $res['raw_status'] ?? $newDocStatus,
                    'from'            => $res['from'] ?? '',
                    'to'              => $res['to'] ?? '',
                    'delivery_branch' => $res['delivery_branch'] ?? '',
                    'steps'           => $res['steps'] ?? [],
                    'timeline'        => $res['timeline'] ?? [],
                    'details'         => $res['details'] ?? [],
                    'summary'         => $res['summary'] ?? '',
                    'synced_at'       => $syncedAt,
                ];
                $db->table('invoices')->where('id', (int) $docInv['id'])->update([
                    'doc_status'          => $newDocStatus,
                    'doc_received_date'   => $recDate,
                    'doc_live_status'     => mb_substr((string) ($res['raw_status'] ?? $newDocStatus), 0, 120),
                    'doc_transit_details' => json_encode($docPayload, JSON_UNESCAPED_UNICODE),
                    'doc_last_synced_at'  => $syncedAt,
                    'updated_at'          => $syncedAt,
                ]);
                self::recordTransitHistory((int) $docInv['id'], 'doc', $cName, $dNum, $res['timeline'] ?? []);
                if ($db->tableExists('invoice_status_history')) {
                    $db->table('invoice_status_history')->insert([
                        'invoice_id'  => (int) $docInv['id'],
                        'status'      => $newDocStatus,
                        'description' => '[Doc Tracking] ' . (string) ($res['summary'] ?? ($res['raw_status'] ?? $newDocStatus)),
                        'created_by'  => session('user_id') ?: null,
                        'created_at'  => $syncedAt,
                    ]);
                }
                $updated++;
                $results[] = [
                    'invoice_number'  => $docInv['invoice_number'],
                    'transport_name'  => $cName . ' (Doc)',
                    'lr_number'       => $dNum,
                    'delivery_status' => $newDocStatus,
                    'raw_status'      => $res['raw_status'] ?? $newDocStatus,
                ];
            }
        }

        $taskId = null;
        if ($createTaskOnError && !empty($errors)) {
            $taskId = self::createOrUpdateErrorTask($errors, $slotHour);
        }

        return [
            'checked' => $checked,
            'updated' => $updated,
            'failed'  => count($errors),
            'results' => $results,
            'errors'  => $errors,
            'task_id' => $taskId,
        ];
    }

    /**
     * Create (or update today's slot) Calendar Task with detailed error breakdown for all failed transports.
     */
    public static function createOrUpdateErrorTask(array $errors, ?int $slotHour = null): ?int
    {
        if (empty($errors)) {
            return null;
        }

        CalendarReminderModel::ensureSchema();
        $db = \Config\Database::connect();
        if (!$db->tableExists('calendar_reminders')) {
            return null;
        }

        $today   = CalendarReminderModel::todayDate();
        $nowTime = date('H:i:s');
        try {
            $istNow  = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata'));
            $nowTime = $istNow->format('H:i:s');
        } catch (\Throwable $e) {
        }

        $slotTag   = $slotHour !== null ? sprintf('%02d', $slotHour) : 'manual';
        $slotLabel = $slotHour !== null
            ? date('g:00 A', mktime($slotHour, 0, 0))
            : date('h:i A', strtotime($nowTime));
        $remTime = $slotHour !== null
            ? sprintf('%02d:00:00', $slotHour)
            : $nowTime;

        $autoKey = "tracking_sync_err_{$today}_{$slotTag}";
        $title   = sprintf('Tracking Sync Failed (%d) — %s Check', count($errors), $slotLabel);

        // Build clean, detailed error summary for all failed transports
        $lines = [
            "Automatic carrier tracking sync encountered errors at {$slotLabel} ({$today}).",
            "Please check the carrier website(s) and update status manually:",
            '',
        ];
        foreach ($errors as $idx => $e) {
            $n = $idx + 1;
            $lines[] = "{$n}. {$e['invoice_number']} | {$e['transport_name']} | LR: {$e['lr_number']} | Customer: {$e['customer_name']}";
            $lines[] = "   Error: {$e['message']}";
            if (!empty($e['debug_log']) && is_array($e['debug_log'])) {
                $tail = array_slice($e['debug_log'], -3);
                foreach ($tail as $dl) {
                    $lines[] = "   Log: {$dl}";
                }
            }
        }
        $description = implode("\n", $lines);
        $now         = date('Y-m-d H:i:s');

        $existing = $db->table('calendar_reminders')
            ->where('auto_key', $autoKey)
            ->get()
            ->getRowArray();

        if ($existing) {
            $taskId = (int) $existing['id'];
            $db->table('calendar_reminders')
                ->where('id', $taskId)
                ->update([
                    'title'       => mb_substr($title, 0, 100),
                    'description' => $description,
                    'status'      => in_array($existing['status'], ['completed', 'cancelled'], true) ? 'new' : $existing['status'],
                    'is_notified' => 0,
                    'updated_at'  => $now,
                ]);
            return $taskId;
        }

        try {
            $db->table('calendar_reminders')->insert([
                'title'         => mb_substr($title, 0, 100),
                'description'   => $description,
                'reminder_date' => $today,
                'reminder_time' => $remTime,
                'priority'      => 'high',
                'assigned_to'   => null,
                'status'        => 'new',
                'is_notified'   => 0,
                'auto_key'      => $autoKey,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $newId = (int) $db->insertID();

            if ($newId > 0 && $db->tableExists('calendar_reminder_history')) {
                $db->table('calendar_reminder_history')->insert([
                    'reminder_id'     => $newId,
                    'reminder_title'  => mb_substr($title, 0, 150),
                    'action'          => 'auto_created',
                    'summary'         => 'Auto-created task for ' . count($errors) . ' failed carrier tracking sync(s) at ' . $slotLabel,
                    'old_values'      => null,
                    'new_values'      => json_encode(['auto_key' => $autoKey, 'failed_count' => count($errors)]),
                    'changed_by'      => null,
                    'changed_by_name' => 'System (Auto)',
                    'created_at'      => $now,
                ]);
            }

            return $newId;
        } catch (\Throwable $e) {
            log_message('warning', 'CarrierTrackingSyncService::createOrUpdateErrorTask error: ' . $e->getMessage());
            return null;
        }
    }
}
