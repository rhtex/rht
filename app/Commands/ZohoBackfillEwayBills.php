<?php

namespace App\Commands;

use App\Services\Zoho\Modules\InvoiceSyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ZohoBackfillEwayBills extends BaseCommand
{
    protected $group       = 'Zoho';
    protected $name        = 'zoho:backfill-ewaybills';
    protected $description = 'Pull Part-A & Part-B e-Way Bill details from Zoho Books for generated e-Way Bills missing vehicle details.';
    protected $usage       = 'zoho:backfill-ewaybills [--limit 100]';
    protected $options     = [
        '--limit' => 'Maximum number of invoices to process (default: 100)',
    ];

    public function run(array $params)
    {
        $limit = (int) ($params['limit'] ?? CLI::getOption('limit') ?? 100);
        if ($limit <= 0) {
            $limit = 100;
        }

        $db = \Config\Database::connect();
        $sql = "
            SELECT i.id AS invoice_id, i.invoice_number
            FROM invoices i
            LEFT JOIN eway_bills e
                ON e.document_id = i.id
                AND e.document_type = 'invoice'
                AND e.status != 'failed'
            WHERE i.status NOT IN ('Void', 'Draft')
              AND (
                  (e.status = 'generated' AND (e.vehicle_number IS NULL OR e.vehicle_number = ''))
                  OR (e.id IS NULL AND i.ewaybill_number IS NOT NULL AND i.ewaybill_number != '')
              )
            ORDER BY i.invoice_number DESC, i.id DESC
            LIMIT {$limit}
        ";

        $rows = $db->query($sql)->getResultArray();
        $total = count($rows);
        CLI::write("Found {$total} invoice(s) to pull e-Way Bill details from Zoho Books...", 'yellow');

        if ($total === 0) {
            return;
        }

        $syncService = new InvoiceSyncService();
        $ok = 0;
        $fail = 0;

        foreach ($rows as $idx => $r) {
            $invId  = (int) $r['invoice_id'];
            $invNum = $r['invoice_number'];
            try {
                $res = $syncService->pullEwayBillForInvoice($invId);
                if (!empty($res['success'])) {
                    $ok++;
                    CLI::write(sprintf("[%d/%d] %s -> OK (%s)", $idx + 1, $total, $invNum, $res['ewaybill_number'] ?? ''), 'green');
                } else {
                    $fail++;
                    CLI::write(sprintf("[%d/%d] %s -> SKIP/FAIL: %s", $idx + 1, $total, $invNum, $res['message'] ?? 'Unknown'), 'red');
                }
            } catch (\Throwable $e) {
                $fail++;
                CLI::write(sprintf("[%d/%d] %s -> ERROR: %s", $idx + 1, $total, $invNum, $e->getMessage()), 'red');
            }
            // Small pause to respect Zoho API rate limits
            usleep(250000);
        }

        CLI::write("Completed. Success: {$ok}, Failed/Skipped: {$fail}", 'cyan');
    }
}
