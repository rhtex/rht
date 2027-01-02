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
            $h = (int) (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata')))->format('G');
            if ($h >= 18) {
                $hour = 18;
            } elseif ($h >= 15) {
                $hour = 15;
            } elseif ($h >= 10) {
                $hour = 10;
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
