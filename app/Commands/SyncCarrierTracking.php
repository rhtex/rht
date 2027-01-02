<?php

namespace App\Commands;

use App\Libraries\CarrierTrackingSyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncCarrierTracking extends BaseCommand
{
    protected $group       = 'Tracking';
    protected $name        = 'tracking:sync';
    protected $description = 'Fetch live status from supported carriers (MSS, AKR, A1, VRL, India Post) for pending shipments (Mon–Sat hourly 9 AM–7 PM IST, Sun every 3 hrs 9 AM–7 PM IST) and create Calendar tasks on errors.';
    protected $usage       = 'tracking:sync [--force]';
    protected $options     = [
        '--force' => 'Run immediately regardless of IST day/hour window or hourly flag.',
    ];

    /** Sunday IST hours (every 3 hours between 9 AM and 7 PM IST: 9 AM, 12 PM, 3 PM, 6 PM) */
    private const SUNDAY_HOURS = [9, 12, 15, 18];

    public function run(array $params)
    {
        $force = array_key_exists('force', $params) || CLI::getOption('force') !== null;

        try {
            $nowIst = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata'));
        } catch (\Throwable $e) {
            $nowIst = new \DateTimeImmutable('now');
        }

        $dow  = (int) $nowIst->format('N'); // 1=Mon .. 7=Sun
        $hour = (int) $nowIst->format('G'); // 0..23 IST
        $ts   = $nowIst->format('Y-m-d H:i');

        // Automatically remove cron log entries older than 60 days
        CarrierTrackingSyncService::pruneCronLogFile(CarrierTrackingSyncService::LOG_RETENTION_DAYS);

        if (!$force) {
            if ($dow === 7) {
                if (!in_array($hour, self::SUNDAY_HOURS, true)) {
                    CLI::write("[{$ts} IST] Skipped: Sunday ({$hour}:00 IST) — runs every 3 hrs from 9 AM–7 PM IST (9 AM, 12 PM, 3 PM, 6 PM).", 'dark_gray');
                    return;
                }
            } elseif (!in_array($hour, CarrierTrackingSyncService::SCHEDULED_HOURS, true)) {
                CLI::write("[{$ts} IST] Skipped: Current IST hour ({$hour}:00) is outside 9 AM–7 PM IST.", 'dark_gray');
                return;
            }
        }

        $res = CarrierTrackingSyncService::syncAllActive($hour, 50, true);
        CLI::write(sprintf(
            '[%s IST] Checked: %d | Updated: %d | Failed: %d%s',
            $ts,
            $res['checked'],
            $res['updated'],
            $res['failed'],
            !empty($res['task_id']) ? (' | Calendar Task #' . $res['task_id'] . ' created/updated') : ''
        ), $res['failed'] > 0 ? 'yellow' : 'green');

        foreach ($res['results'] ?? [] as $ok) {
            CLI::write(sprintf(
                '  [OK] %s | %s | LR: %s | %s (%s)',
                $ok['invoice_number'] ?? '-',
                $ok['transport_name'] ?? '-',
                $ok['lr_number'] ?? '-',
                $ok['delivery_status'] ?? '-',
                $ok['raw_status'] ?? '-'
            ));
        }
        foreach ($res['errors'] ?? [] as $err) {
            CLI::write(sprintf(
                '  [ERR] %s | %s | LR: %s | %s',
                $err['invoice_number'] ?? '-',
                $err['transport_name'] ?? '-',
                $err['lr_number'] ?? '-',
                $err['message'] ?? 'Unknown error'
            ), 'red');
        }
    }
}

