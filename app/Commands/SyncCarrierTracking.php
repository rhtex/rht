<?php

namespace App\Commands;

use App\Libraries\CarrierTrackingSyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncCarrierTracking extends BaseCommand
{
    protected $group       = 'Tracking';
    protected $name        = 'tracking:sync';
    protected $description = 'Fetch live status from supported carriers (MSS, AKR Express) for active shipments and log Calendar tasks on errors.';

    public function run(array $params)
    {
        $hour = null;
        try {
            $nowIst = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata'));
            $dow    = (int) $nowIst->format('N');
            $h      = (int) $nowIst->format('G');
            if ($dow >= 1 && $dow <= 6 && in_array($h, CarrierTrackingSyncService::SCHEDULED_HOURS, true)) {
                $hour = $h;
            }
        } catch (\Throwable $e) {
        }

        $res = CarrierTrackingSyncService::syncAllActive($hour);
        CLI::write(sprintf(
            'Checked: %d | Updated: %d | Failed: %d%s',
            $res['checked'],
            $res['updated'],
            $res['failed'],
            !empty($res['task_id']) ? (' | Calendar Task #' . $res['task_id'] . ' created/updated') : ''
        ), $res['failed'] > 0 ? 'yellow' : 'green');
    }
}
