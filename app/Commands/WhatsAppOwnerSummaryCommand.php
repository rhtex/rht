<?php

namespace App\Commands;

use App\Libraries\WhatsAppNotifier;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class WhatsAppOwnerSummaryCommand extends BaseCommand
{
    protected $group       = 'WhatsApp';
    protected $name        = 'whatsapp:owner-summary';
    protected $description = 'Send the Daily Owner Morning Brief via the official Meta WhatsApp Cloud API.';
    protected $usage       = 'whatsapp:owner-summary';

    public function run(array $params)
    {
        $notifier = new WhatsAppNotifier();
        $cfg = $notifier->getNotificationConfig();

        if (($cfg['whatsapp_owner_summary_enabled'] ?? '0') !== '1') {
            CLI::write('Daily Owner Summary is disabled in WhatsApp Meta API settings.', 'yellow');
            return;
        }

        $res = $notifier->sendDailyOwnerSummary();
        if (!empty($res['success'])) {
            CLI::write($res['message'] ?? 'Daily Owner Summary sent.', 'green');
        } else {
            CLI::error($res['message'] ?? 'Failed to send Daily Owner Summary.');
        }
    }
}
