<?php

namespace App\Libraries;

use App\Models\InvoiceModel;
use App\Models\SettingModel;
use App\Models\TransportModel;

/**
 * High-level WhatsApp notification dispatcher using the official Meta Cloud API.
 *
 * Scope:
 *  - Daily Owner Summary (internal morning brief for management)
 *  - Customer Invoice notification (invoice details only — NO payment reminders/receipts)
 *  - Customer Dispatch / LR Tracking update
 */
class WhatsAppNotifier
{
    protected WhatsAppMetaService $meta;
    protected SettingModel $settingModel;

    public function __construct()
    {
        $this->meta         = new WhatsAppMetaService();
        $this->settingModel = new SettingModel();
    }

    /**
     * Load notification-specific settings from the settings table.
     */
    public function getNotificationConfig(): array
    {
        $keys = [
            'whatsapp_owner_summary_enabled',
            'whatsapp_owner_phone',
            'whatsapp_tpl_owner_summary',
            'whatsapp_tpl_invoice',
            'whatsapp_tpl_dispatch',
        ];

        $rows = $this->settingModel->whereIn('setting_key', $keys)->findAll();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['setting_key']] = trim((string) ($r['setting_value'] ?? ''));
        }

        return [
            'whatsapp_owner_summary_enabled' => $map['whatsapp_owner_summary_enabled'] ?? '0',
            'whatsapp_owner_phone'           => $map['whatsapp_owner_phone'] ?? '',
            'whatsapp_tpl_owner_summary'     => $map['whatsapp_tpl_owner_summary'] ?? '',
            'whatsapp_tpl_invoice'           => $map['whatsapp_tpl_invoice'] ?? '',
            'whatsapp_tpl_dispatch'          => $map['whatsapp_tpl_dispatch'] ?? '',
        ];
    }

    /**
     * Gather live ERP figures for the Daily Owner Summary.
     */
    public function buildDailyOwnerSummaryData(): array
    {
        $db        = \Config\Database::connect();
        $today     = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // Yesterday's sales invoices
        $ySales = $db->table('invoices')
            ->select('COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total')
            ->where('invoice_date', $yesterday)
            ->whereNotIn('status', ['Void', 'Draft'])
            ->get()
            ->getRowArray() ?? ['cnt' => 0, 'total' => 0];

        // Yesterday's collections (owner-only summary)
        $yCollections = ['cnt' => 0, 'total' => 0];
        if ($db->tableExists('invoice_payments')) {
            $yCollections = $db->table('invoice_payments')
                ->select('COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total')
                ->where('payment_date', $yesterday)
                ->get()
                ->getRowArray() ?? ['cnt' => 0, 'total' => 0];
        }

        // Receivables snapshot
        $rec = $db->table('invoices')
            ->select("COALESCE(SUM(balance), 0) as total,
                      COALESCE(SUM(CASE WHEN due_date < '{$today}' THEN balance ELSE 0 END), 0) as overdue,
                      SUM(CASE WHEN due_date < '{$today}' THEN 1 ELSE 0 END) as overdue_cnt")
            ->whereNotIn('status', ['Void', 'Draft'])
            ->where('balance >', 0)
            ->get()
            ->getRowArray() ?? ['total' => 0, 'overdue' => 0, 'overdue_cnt' => 0];

        // Payables snapshot
        $pay = $db->table('bills')
            ->select("COALESCE(SUM(balance), 0) as total,
                      COALESCE(SUM(CASE WHEN due_date < '{$today}' THEN balance ELSE 0 END), 0) as overdue")
            ->whereNotIn('status', ['Void', 'Draft'])
            ->where('balance >', 0)
            ->get()
            ->getRowArray() ?? ['total' => 0, 'overdue' => 0];

        // Pending dispatches
        $pendingDispatches = 0;
        if ($db->fieldExists('delivery_status', 'invoices')) {
            $pendingDispatches = (int) $db->table('invoices')
                ->whereNotIn('status', ['Void', 'Draft'])
                ->groupStart()
                    ->whereIn('delivery_status', ['Pending', 'Booked', 'In Transit'])
                    ->orWhere('delivery_status IS NULL', null, false)
                    ->orWhere('delivery_status', '')
                ->groupEnd()
                ->countAllResults();
        }

        // Pending suspense
        $pendingSuspense = 0;
        if ($db->tableExists('purchase_suspenses')) {
            $pendingSuspense = (int) $db->table('purchase_suspenses')
                ->whereIn('status', ['Waiting for Data', 'Partially Resolved'])
                ->countAllResults();
        }

        // Pending purchase orders
        $pendingPOs = 0;
        if ($db->tableExists('purchase_orders')) {
            $pendingPOs = (int) $db->table('purchase_orders')
                ->whereIn('status', ['Draft', 'Issued', 'Approved', 'Partially Received'])
                ->countAllResults();
        }

        // Due today cheques (if table exists)
        $dueCheques = 0;
        if ($db->tableExists('cheque_deposits')) {
            $dueCheques = (int) $db->table('cheque_deposits')
                ->where('cheque_date <=', $today)
                ->whereIn('status', ['Pending', 'Scheduled'])
                ->countAllResults();
        }

        return [
            'today'              => $today,
            'yesterday'          => $yesterday,
            'yesterday_sales_cnt' => (int) ($ySales['cnt'] ?? 0),
            'yesterday_sales'    => (float) ($ySales['total'] ?? 0),
            'yesterday_col_cnt'  => (int) ($yCollections['cnt'] ?? 0),
            'yesterday_col'      => (float) ($yCollections['total'] ?? 0),
            'receivable_total'   => (float) ($rec['total'] ?? 0),
            'receivable_overdue' => (float) ($rec['overdue'] ?? 0),
            'overdue_inv_cnt'    => (int) ($rec['overdue_cnt'] ?? 0),
            'payable_total'      => (float) ($pay['total'] ?? 0),
            'payable_overdue'    => (float) ($pay['overdue'] ?? 0),
            'pending_dispatches' => $pendingDispatches,
            'pending_suspense'   => $pendingSuspense,
            'pending_pos'        => $pendingPOs,
            'due_cheques'        => $dueCheques,
        ];
    }

    /**
     * Format the Daily Owner Summary as a crisp WhatsApp message.
     */
    public function buildDailyOwnerSummaryText(?array $data = null): string
    {
        $d = $data ?? $this->buildDailyOwnerSummaryData();
        $appName = trim((string) get_setting('org_name', get_setting('app_name', 'RHT ERP')));
        $todayFmt = date('d/m/Y', strtotime($d['today']));
        $yFmt     = date('d/m/Y', strtotime($d['yesterday']));

        $lines = [
            "*{$appName} — Morning Brief*",
            "Date: {$todayFmt}",
            '',
            "*Yesterday ({$yFmt})*",
            "• Sales: ₹{$this->fmt($d['yesterday_sales'])} ({$d['yesterday_sales_cnt']} inv)",
            "• Collections: ₹{$this->fmt($d['yesterday_col'])} ({$d['yesterday_col_cnt']} rcpt)",
            '',
            "*Cashflow Snapshot*",
            "• Receivables: ₹{$this->fmt($d['receivable_total'])} (Overdue: ₹{$this->fmt($d['receivable_overdue'])} · {$d['overdue_inv_cnt']} inv)",
            "• Payables: ₹{$this->fmt($d['payable_total'])} (Overdue: ₹{$this->fmt($d['payable_overdue'])})",
            '',
            "*Pending Actions*",
            "• Pending Dispatches: {$d['pending_dispatches']}",
            "• Pending Suspense: {$d['pending_suspense']}",
            "• Pending POs: {$d['pending_pos']}",
        ];

        if ($d['due_cheques'] > 0) {
            $lines[] = "• Cheques Due Today: {$d['due_cheques']}";
        }

        return implode("\n", $lines);
    }

    /**
     * Send the Daily Owner Summary to one or more owner phone numbers (comma-separated).
     */
    public function sendDailyOwnerSummary(?string $overridePhone = null): array
    {
        $cfg = $this->getNotificationConfig();
        $metaCfg = $this->meta->getConfig();

        if (!$this->meta->isConfigured($metaCfg)) {
            return ['success' => false, 'message' => 'Meta WhatsApp API credentials are not configured.'];
        }

        $rawPhones = trim((string) ($overridePhone ?? $cfg['whatsapp_owner_phone']));
        if ($rawPhones === '') {
            return ['success' => false, 'message' => 'Owner WhatsApp number is not configured.'];
        }

        $phones = array_values(array_filter(array_map('trim', explode(',', $rawPhones))));
        if (empty($phones)) {
            return ['success' => false, 'message' => 'No valid owner WhatsApp number found.'];
        }

        $data = $this->buildDailyOwnerSummaryData();
        $text = $this->buildDailyOwnerSummaryText($data);
        $tpl  = $cfg['whatsapp_tpl_owner_summary'];

        $sent = 0;
        $failed = 0;
        $errors = [];

        foreach ($phones as $phone) {
            if ($tpl !== '') {
                // Single-line compact summary for Meta template body parameter {{1}}
                $oneLine = $this->sanitizeParam(str_replace("\n", ' | ', str_replace('*', '', $text)), 950);
                $res = $this->meta->sendTemplate($phone, $tpl, $metaCfg['whatsapp_default_template_lang'], [
                    [
                        'type'       => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $oneLine],
                        ],
                    ],
                ]);
            } else {
                $res = $this->meta->sendText($phone, $text);
            }

            if (!empty($res['success'])) {
                $sent++;
            } else {
                $failed++;
                $errors[] = "{$phone}: " . ($res['message'] ?? 'Unknown error');
            }
        }

        if ($sent > 0 && $failed === 0) {
            return [
                'success' => true,
                'sent'    => $sent,
                'failed'  => 0,
                'message' => "Daily Owner Summary sent to {$sent} number(s).",
            ];
        }

        if ($sent > 0) {
            return [
                'success' => true,
                'sent'    => $sent,
                'failed'  => $failed,
                'message' => "Sent to {$sent}, failed for {$failed}: " . implode('; ', $errors),
            ];
        }

        return [
            'success' => false,
            'sent'    => 0,
            'failed'  => $failed,
            'message' => 'Failed to send owner summary: ' . implode('; ', $errors),
        ];
    }

    /**
     * Send Invoice notification to customer (invoice details only — NO payment reminders/receipts).
     */
    public function sendInvoiceToCustomer(int $invoiceId, ?string $overridePhone = null): array
    {
        $metaCfg = $this->meta->getConfig();
        if (!$this->meta->isEnabled($metaCfg)) {
            return ['success' => false, 'message' => 'WhatsApp Meta API is disabled or not configured.'];
        }

        $invoiceModel = new InvoiceModel();
        $inv = $invoiceModel->getInvoiceById($invoiceId);
        if (!$inv) {
            return ['success' => false, 'message' => 'Invoice not found.'];
        }

        $phone = trim((string) ($overridePhone ?? ''));
        if ($phone === '') {
            $phone = trim((string) ($inv['customer_whatsapp'] ?? ''));
        }
        if ($phone === '') {
            $phone = trim((string) ($inv['customer_phone'] ?? ''));
        }
        if ($phone === '') {
            return ['success' => false, 'message' => 'No WhatsApp or phone number found for this customer.'];
        }

        $cfg      = $this->getNotificationConfig();
        $company  = trim((string) get_setting('org_name', get_setting('app_name', 'Rasi Handloom Textiles')));
        $custName = trim((string) ($inv['customer_name'] ?? 'Customer'));
        $invNo    = trim((string) ($inv['invoice_number'] ?? ('#' . $invoiceId)));
        $invDate  = !empty($inv['invoice_date']) ? date('d/m/Y', strtotime($inv['invoice_date'])) : date('d/m/Y');
        $totalStr = '₹' . $this->fmt((float) ($inv['total_amount'] ?? 0));

        if ($cfg['whatsapp_tpl_invoice'] !== '') {
            return $this->meta->sendTemplate($phone, $cfg['whatsapp_tpl_invoice'], $metaCfg['whatsapp_default_template_lang'], [
                [
                    'type'       => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => $this->sanitizeParam($custName, 120)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($invNo, 60)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($invDate, 30)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($totalStr, 40)],
                    ],
                ],
            ]);
        }

        $lines = [
            "Hello {$custName},",
            '',
            "Your invoice has been generated by *{$company}*:",
            "• Invoice No: *{$invNo}*",
            "• Date: {$invDate}",
            "• Invoice Value: *{$totalStr}*",
        ];

        if (!empty($inv['waybill_number']) || !empty($inv['transport_name'])) {
            $lines[] = '';
            $lines[] = '*Dispatch Details*';
            if (!empty($inv['transport_name'])) {
                $lines[] = "• Transport: {$inv['transport_name']}";
            }
            if (!empty($inv['waybill_number'])) {
                $lines[] = "• LR / Waybill No: *{$inv['waybill_number']}*";
            }
            if (!empty($inv['delivery_status'])) {
                $lines[] = "• Status: {$inv['delivery_status']}";
            }
            $trackUrl = TransportModel::resolveTrackingUrl($inv['transport_name'] ?? '', $inv['waybill_number'] ?? '');
            if ($trackUrl) {
                $lines[] = "• Track: {$trackUrl}";
            }
        }

        $lines[] = '';
        $lines[] = "Thank you for your business!";

        return $this->meta->sendText($phone, implode("\n", $lines), true);
    }

    /**
     * Send Dispatch / LR Tracking update to customer (NO payment notifications).
     */
    public function sendDispatchUpdateToCustomer(int $invoiceId, ?string $overridePhone = null): array
    {
        $metaCfg = $this->meta->getConfig();
        if (!$this->meta->isEnabled($metaCfg)) {
            return ['success' => false, 'message' => 'WhatsApp Meta API is disabled or not configured.'];
        }

        $invoiceModel = new InvoiceModel();
        $inv = $invoiceModel->getInvoiceById($invoiceId);
        if (!$inv) {
            return ['success' => false, 'message' => 'Invoice not found.'];
        }

        $phone = trim((string) ($overridePhone ?? ''));
        if ($phone === '') {
            $phone = trim((string) ($inv['customer_whatsapp'] ?? ''));
        }
        if ($phone === '') {
            $phone = trim((string) ($inv['customer_phone'] ?? ''));
        }
        if ($phone === '') {
            return ['success' => false, 'message' => 'No WhatsApp or phone number found for this customer.'];
        }

        $cfg       = $this->getNotificationConfig();
        $company   = trim((string) get_setting('org_name', get_setting('app_name', 'Rasi Handloom Textiles')));
        $custName  = trim((string) ($inv['customer_name'] ?? 'Customer'));
        $invNo     = trim((string) ($inv['invoice_number'] ?? ('#' . $invoiceId)));
        $transport = trim((string) ($inv['transport_name'] ?? '-'));
        $lrNo      = trim((string) ($inv['waybill_number'] ?? '-'));
        $wbDate    = !empty($inv['waybill_date']) ? date('d/m/Y', strtotime($inv['waybill_date'])) : '-';
        $status    = trim((string) ($inv['delivery_status'] ?? 'Booked'));
        $bales     = (string) ($inv['num_bales'] ?? '');
        $ewbNo     = trim((string) ($inv['ewaybill_number'] ?? ''));
        $trackUrl  = TransportModel::resolveTrackingUrl($inv['transport_name'] ?? '', $inv['waybill_number'] ?? '') ?: 'N/A';

        if ($cfg['whatsapp_tpl_dispatch'] !== '') {
            return $this->meta->sendTemplate($phone, $cfg['whatsapp_tpl_dispatch'], $metaCfg['whatsapp_default_template_lang'], [
                [
                    'type'       => 'body',
                    'parameters' => [
                        ['type' => 'text', 'text' => $this->sanitizeParam($custName, 120)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($invNo, 60)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($transport, 100)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($lrNo, 60)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($status, 40)],
                        ['type' => 'text', 'text' => $this->sanitizeParam($trackUrl, 200)],
                    ],
                ],
            ]);
        }

        $lines = [
            "Hello {$custName},",
            '',
            "Dispatch update for your order from *{$company}*:",
            "• Invoice No: *{$invNo}*",
            "• Transport: {$transport}",
            "• LR / Waybill No: *{$lrNo}*",
            "• Dispatch Date: {$wbDate}",
            "• Status: *{$status}*",
        ];

        if ($bales !== '' && (int) $bales > 0) {
            $lines[] = "• No. of Bales: {$bales}";
        }
        if ($ewbNo !== '') {
            $lines[] = "• e-Way Bill No: {$ewbNo}";
        }
        if ($trackUrl !== 'N/A') {
            $lines[] = "• Track Shipment: {$trackUrl}";
        }

        $lines[] = '';
        $lines[] = "Thank you for choosing {$company}!";

        return $this->meta->sendText($phone, implode("\n", $lines), true);
    }

    protected function fmt(float $amount): string
    {
        if (function_exists('format_inr')) {
            return format_inr($amount);
        }
        return number_format($amount, 2);
    }

    /**
     * Meta Cloud API template parameters cannot contain newlines, tabs, or >4 consecutive spaces.
     */
    protected function sanitizeParam(string $value, int $maxLen = 500): string
    {
        $clean = preg_replace('/[\r\n\t]+/', ' ', $value);
        $clean = preg_replace('/\s{2,}/', ' ', (string) $clean);
        $clean = trim((string) $clean);
        if (mb_strlen($clean) > $maxLen) {
            $clean = mb_substr($clean, 0, $maxLen - 3) . '...';
        }
        return $clean !== '' ? $clean : '-';
    }
}
