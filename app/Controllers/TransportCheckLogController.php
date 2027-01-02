<?php

namespace App\Controllers;

use App\Libraries\CarrierTrackingSyncService;

class TransportCheckLogController extends BaseController
{
    public function index()
    {
        $retentionDays = CarrierTrackingSyncService::LOG_RETENTION_DAYS;
        $prunedLines   = CarrierTrackingSyncService::pruneCronLogFile($retentionDays);

        $filters = [
            'status'    => trim((string) ($this->request->getGet('status') ?? '')),
            'from_date' => trim((string) ($this->request->getGet('from_date') ?? '')),
            'to_date'   => trim((string) ($this->request->getGet('to_date') ?? '')),
            'search'    => trim((string) ($this->request->getGet('search') ?? '')),
        ];

        $logPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'tracking_cron.log';
        $runs    = [];
        $stats   = [
            'total_runs'   => 0,
            'ok_runs'      => 0,
            'failed_runs'  => 0,
            'skipped_runs' => 0,
            'last_run'     => null,
        ];

        if (is_file($logPath) && is_readable($logPath)) {
            $rawLines = @file($logPath, FILE_IGNORE_NEW_LINES) ?: [];
            $current  = null;

            foreach ($rawLines as $rawLine) {
                $clean = trim(preg_replace('/\x1B\[[0-9;]*[A-Za-z]/', '', $rawLine));
                if ($clean === '' || str_starts_with($clean, 'CodeIgniter v')) {
                    continue;
                }

                // Start of a new cron run line: "[YYYY-MM-DD HH:MM IST] ..."
                if (preg_match('/^\[(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2}(?::\d{2})?)\s*IST\]\s*(.*)$/i', $clean, $m)) {
                    if ($current !== null) {
                        $runs[] = $current;
                    }
                    $dateStr = $m[1];
                    $timeStr = $m[2];
                    $msg     = trim($m[3]);

                    $checked = 0;
                    $updated = 0;
                    $failed  = 0;
                    $status  = 'info';

                    if (stripos($msg, 'Skipped:') === 0) {
                        $status = 'skipped';
                    } elseif (preg_match('/Checked:\s*(\d+)\s*\|\s*Updated:\s*(\d+)\s*\|\s*Failed:\s*(\d+)/i', $msg, $cm)) {
                        $checked = (int) $cm[1];
                        $updated = (int) $cm[2];
                        $failed  = (int) $cm[3];
                        $status  = $failed > 0 ? 'failed' : 'success';
                    } elseif (stripos($msg, 'error') !== false || stripos($msg, 'fatal') !== false) {
                        $status = 'failed';
                    }

                    $current = [
                        'date'      => $dateStr,
                        'time'      => $timeStr,
                        'datetime'  => $dateStr . ' ' . $timeStr,
                        'status'    => $status,
                        'checked'   => $checked,
                        'updated'   => $updated,
                        'failed'    => $failed,
                        'summary'   => $msg,
                        'items'     => [],
                        'raw_lines' => [$clean],
                    ];
                    continue;
                }

                // Detail line belonging to current run (e.g. "[OK] INV-..." or "[ERR] INV-..." or PHP error)
                if ($current === null) {
                    $current = [
                        'date'      => date('Y-m-d'),
                        'time'      => '',
                        'datetime'  => '',
                        'status'    => (stripos($clean, 'error') !== false || stripos($clean, 'fatal') !== false) ? 'failed' : 'info',
                        'checked'   => 0,
                        'updated'   => 0,
                        'failed'    => 0,
                        'summary'   => $clean,
                        'items'     => [],
                        'raw_lines' => [$clean],
                    ];
                    continue;
                }

                $current['raw_lines'][] = $clean;
                if (preg_match('/^\[(OK|ERR)\]\s*(.+)$/i', $clean, $im)) {
                    $isOk  = strtoupper($im[1]) === 'OK';
                    $parts = array_map('trim', explode('|', $im[2]));
                    $current['items'][] = [
                        'ok'        => $isOk,
                        'invoice'   => $parts[0] ?? '-',
                        'transport' => $parts[1] ?? '-',
                        'lr'        => preg_replace('/^LR:\s*/i', '', $parts[2] ?? '-'),
                        'detail'    => $parts[3] ?? $im[2],
                    ];
                    if (!$isOk) {
                        $current['status'] = 'failed';
                    }
                } elseif (stripos($clean, 'error') !== false || stripos($clean, 'fatal') !== false || stripos($clean, 'exception') !== false) {
                    $current['status'] = 'failed';
                    $current['items'][] = [
                        'ok'        => false,
                        'invoice'   => '-',
                        'transport' => 'System',
                        'lr'        => '-',
                        'detail'    => $clean,
                    ];
                }
            }
            if ($current !== null) {
                $runs[] = $current;
            }
        }

        // Newest runs first
        $runs = array_reverse($runs);

        foreach ($runs as $r) {
            $stats['total_runs']++;
            if ($r['status'] === 'success') {
                $stats['ok_runs']++;
            } elseif ($r['status'] === 'failed') {
                $stats['failed_runs']++;
            } elseif ($r['status'] === 'skipped') {
                $stats['skipped_runs']++;
            }
        }
        if (!empty($runs[0]['datetime'])) {
            $stats['last_run'] = $runs[0]['datetime'];
        }

        // Apply filters
        $filtered = array_values(array_filter($runs, static function (array $r) use ($filters): bool {
            if ($filters['status'] !== '' && $r['status'] !== $filters['status']) {
                return false;
            }
            if ($filters['from_date'] !== '' && $r['date'] < $filters['from_date']) {
                return false;
            }
            if ($filters['to_date'] !== '' && $r['date'] > $filters['to_date']) {
                return false;
            }
            if ($filters['search'] !== '') {
                $hay = strtolower(implode(' ', $r['raw_lines']));
                if (!str_contains($hay, strtolower($filters['search']))) {
                    return false;
                }
            }
            return true;
        }));

        return view('settings/transport_check_logs', [
            'title'         => 'Transport Check Logs',
            'runs'          => array_slice($filtered, 0, 200),
            'totalFiltered' => count($filtered),
            'stats'         => $stats,
            'filters'       => $filters,
            'retentionDays' => $retentionDays,
            'prunedLines'   => $prunedLines,
            'logPath'       => 'writable/logs/tracking_cron.log',
            'logExists'     => is_file($logPath),
            'logSizeKb'     => is_file($logPath) ? round(filesize($logPath) / 1024, 1) : 0,
        ]);
    }
}
