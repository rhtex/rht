<?php

namespace App\Services\Zoho\Modules;

use App\Models\AccountingModel;
use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Services\Zoho\ZohoHashService;
use App\Services\Zoho\ZohoSyncContext;

class InvoiceSyncService extends AbstractModuleSyncService
{
    protected InvoiceModel $invoiceModel;
    protected InvoiceItemModel $itemModel;

    public function __construct($client = null)
    {
        parent::__construct($client);
        $this->invoiceModel = new InvoiceModel();
        $this->itemModel    = new InvoiceItemModel();
    }

    public static function extractZohoDiscount(array $zohoInv): array
    {
        $rawDisc = $zohoInv['discount'] ?? null;
        $discPct = isset($zohoInv['discount_percent']) ? (float) $zohoInv['discount_percent'] : 0.0;

        if ($discPct > 0) {
            return ['discount_amount' => $discPct, 'discount_type' => 'Percentage'];
        }
        if (is_string($rawDisc) && str_contains($rawDisc, '%')) {
            $parsedPct = (float) str_replace('%', '', $rawDisc);
            if ($parsedPct > 0) {
                return ['discount_amount' => $parsedPct, 'discount_type' => 'Percentage'];
            }
        }

        return [
            'discount_amount' => (float) ($zohoInv['discount_total'] ?? $rawDisc ?? 0),
            'discount_type'   => 'Fixed',
        ];
    }

    public function getModuleName(): string
    {
        return 'invoices';
    }

    public function pushToZoho(int $localId, string $operation = 'UPDATE'): array
    {
        $mapping = $this->mappingModel->findByLocal('invoices', $localId);
        $invoice = $this->invoiceModel->getInvoiceById($localId);

        // Handle Delete or Void
        if ($operation === 'DELETE' || $operation === 'VOID' || !$invoice || ($invoice['status'] ?? '') === 'Void') {
            if (!$mapping || empty($mapping['zoho_record_id'])) {
                return ['success' => true, 'message' => 'Invoice was not synced to Zoho; nothing to delete/void.'];
            }
            $zohoId = $mapping['zoho_record_id'];

            if ($invoice && (float) ($invoice['paid_amount'] ?? 0) > 0) {
                $msg = 'Cannot delete or void Invoice #' . $invoice['invoice_number'] . ' in Zoho Books because payments are applied. Please delete or unlink the receipt first.';
                $this->mappingModel->markStatus('invoices', $localId, 'FAILED', $msg);
                return ['success' => false, 'message' => $msg];
            }

            if ($operation === 'VOID' || ($invoice && ($invoice['status'] ?? '') === 'Void')) {
                $voidRes = $this->client->post("/invoices/{$zohoId}/status/void", [], [], [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'zoho_record_id'  => $zohoId,
                    'operation'       => 'VOID',
                ]);
                if (!empty($voidRes['success'])) {
                    $this->mappingModel->markStatus('invoices', $localId, 'VOIDED');
                    return ['success' => true, 'message' => 'Invoice voided in Zoho Books.'];
                }
                $this->mappingModel->markStatus('invoices', $localId, 'FAILED', $voidRes['message'] ?? 'Void failed in Zoho Books');
                return $voidRes;
            }

            $delRes = $this->client->delete("/invoices/{$zohoId}", [], [
                'module'          => 'invoices',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'DELETE',
            ]);
            if (!empty($delRes['success'])) {
                $this->mappingModel->markStatus('invoices', $localId, 'DELETED_IN_ZOHO');
                return ['success' => true, 'message' => 'Invoice deleted in Zoho Books.'];
            }

            // Fallback to Void if Zoho restricts hard-deleting an issued invoice
            $voidFallback = $this->client->post("/invoices/{$zohoId}/status/void", [], [], [
                'module'          => 'invoices',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'VOID_FALLBACK',
            ]);
            if (!empty($voidFallback['success'])) {
                $this->mappingModel->markStatus('invoices', $localId, 'VOIDED');
                return ['success' => true, 'message' => 'Invoice voided in Zoho Books (hard delete restricted).'];
            }

            $this->mappingModel->markStatus('invoices', $localId, 'FAILED', $delRes['message'] ?? 'Delete restricted in Zoho Books');
            return $delRes;
        }

        $items           = $invoice['items'] ?? [];
        $normalizedLocal = $this->normalizeLocalInvoice($invoice, $items);

        if ($mapping && !empty($mapping['zoho_record_id']) && !empty($mapping['local_version_hash'])) {
            if (ZohoHashService::hash($normalizedLocal) === $mapping['local_version_hash'] && $mapping['sync_status'] === 'SYNCED') {
                return [
                    'success'        => true,
                    'skipped'        => true,
                    'zoho_record_id' => $mapping['zoho_record_id'],
                    'message'        => 'Invoice unchanged since last sync.',
                ];
            }
        }

        $zohoCustomerId = $this->ensureZohoCustomerId((int) $invoice['customer_id']);
        if (empty($zohoCustomerId)) {
            $msg = 'Unable to sync Customer #' . $invoice['customer_id'] . ' to Zoho Books for Invoice #' . $invoice['invoice_number'];
            $this->mappingModel->markStatus('invoices', $localId, 'FAILED', $msg);
            return ['success' => false, 'message' => $msg];
        }

        $zohoId = $mapping['zoho_record_id'] ?? null;
        if (empty($zohoId) && !empty($invoice['invoice_number'])) {
            $zohoId = $this->resolveUnmappedZohoIdByNumber(
                'invoices',
                $localId,
                '/invoices',
                ['invoice_number' => $invoice['invoice_number']],
                'invoices',
                'invoice_id',
                (string) ($invoice['invoice_date'] ?? '')
            );
        }

        $payload = $this->buildZohoPayload($invoice, $items, $zohoCustomerId);
        $query   = ['ignore_auto_number_generation' => 'true'];

        // If this invoice was converted from a Quotation, attach its Zoho estimate ID via `invoiced_estimate_id`
        // so Zoho Books automatically links them and marks the Estimate as "Invoiced" (works on both CREATE and UPDATE).
        $linkedZohoEstimateId = $this->resolveLinkedZohoEstimateId($localId);
        if ($linkedZohoEstimateId !== null) {
            $payload['invoiced_estimate_id'] = $linkedZohoEstimateId;
        }

        if (!empty($zohoId)) {
            // When updating a sent/existing invoice, Zoho Books requires a reason string in the payload
            if (empty($payload['reason'])) {
                $reqReason = trim((string) (service('request')->getPost('zoho_update_reason') ?? ''));
                $payload['reason'] = $reqReason !== '' ? $reqReason : 'Updated invoice details from ERP';
            }
            $res = $this->client->put("/invoices/{$zohoId}", $payload, $query, [
                'module'          => 'invoices',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'UPDATE',
            ]);
            if (empty($res['success']) && !empty($payload['invoiced_estimate_id'])) {
                unset($payload['invoiced_estimate_id']);
                $res = $this->client->put("/invoices/{$zohoId}", $payload, $query, [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'zoho_record_id'  => $zohoId,
                    'operation'       => 'UPDATE_RETRY_NO_ESTIMATE',
                ]);
            }
        } else {
            $res = $this->client->post('/invoices', $payload, $query, [
                'module'          => 'invoices',
                'local_record_id' => $localId,
                'operation'       => 'CREATE',
            ]);

            // Safety fallback: if Zoho rejects invoiced_estimate_id (e.g., already invoiced or different customer),
            // retry creating the invoice without invoiced_estimate_id so invoice sync never fails.
            if (empty($res['success']) && !empty($payload['invoiced_estimate_id'])) {
                unset($payload['invoiced_estimate_id']);
                $res = $this->client->post('/invoices', $payload, $query, [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'operation'       => 'CREATE_RETRY_NO_ESTIMATE',
                ]);
            }
        }

        if (empty($res['success'])) {
            $this->mappingModel->markStatus('invoices', $localId, 'FAILED', $res['message'] ?? 'Invoice sync failed');
            return $res;
        }

        $zohoInv   = $res['data']['invoice'] ?? [];
        $newZohoId = (string) ($zohoInv['invoice_id'] ?? $zohoId);

        // If local invoice is Open/Paid/Partially Paid and Zoho created it as Draft, mark as Sent in Zoho so it posts to Zoho AR
        $localStatus = $invoice['status'] ?? 'Open';
        $zohoStatus  = strtolower((string) ($zohoInv['status'] ?? 'draft'));
        if ($localStatus !== 'Draft' && $zohoStatus === 'draft' && !empty($newZohoId)) {
            $this->client->post("/invoices/{$newZohoId}/status/sent", [], [], [
                'module'          => 'invoices',
                'local_record_id' => $localId,
                'zoho_record_id'  => $newZohoId,
                'operation'       => 'MARK_SENT',
            ]);
            $zohoInv['status'] = 'sent';
        }

        $normalizedZoho = !empty($zohoInv) ? $this->normalizeZohoInvoice($zohoInv) : $normalizedLocal;

        $this->saveMapping(
            $localId,
            $newZohoId,
            $invoice['invoice_number'],
            $normalizedLocal,
            $normalizedZoho,
            'TO_ZOHO',
            $zohoInv['last_modified_time'] ?? null
        );

        return [
            'success'        => true,
            'zoho_record_id' => $newZohoId,
            'message'        => 'Invoice synchronized to Zoho Books.',
        ];
    }

    public function pullFromZoho(bool $incremental = false, bool $checkConflicts = true): array
    {
        $query = [];
        if ($incremental) {
            $cursor = $this->cursorModel->getCursor('invoices');
            if (!empty($cursor['last_zoho_modified_time'])) {
                $query['last_modified_time'] = $cursor['last_zoho_modified_time'];
            }
        }

        $listRes = $this->client->getAllPages('/invoices', 'invoices', $query, 50, [
            'module'    => 'invoices',
            'direction' => 'FROM_ZOHO',
            'operation' => 'LIST_INVOICES',
        ]);

        if (empty($listRes['success'])) {
            return $listRes;
        }

        $stats = [
            'total_processed' => 0,
            'created_count'   => 0,
            'updated_count'   => 0,
            'skipped_count'   => 0,
            'conflict_count'  => 0,
            'failed_count'    => 0,
        ];
        $latestModified = null;
        $totalRecords = count($listRes['records']);
        $idx = 0;
        $this->emitProgress(15, "Retrieved {$totalRecords} invoice(s) from Zoho Books. Starting import...", ['total' => $totalRecords]);

        foreach ($listRes['records'] as $summary) {
            $idx++;
            $stats['total_processed']++;
            $zohoId = (string) ($summary['invoice_id'] ?? '');
            $invNum = $summary['invoice_number'] ?? $zohoId;
            $pct    = 15 + (int) round(($idx / max(1, $totalRecords)) * 80);

            if ($zohoId === '') {
                continue;
            }

            $mapping = $this->mappingModel->findByZoho('invoices', $zohoId);
            if ($mapping && !empty($summary['last_modified_time']) && $mapping['zoho_last_modified_time'] === $summary['last_modified_time'] && $mapping['sync_status'] === 'SYNCED') {
                $stats['skipped_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Skipped unchanged Invoice #{$invNum}", ['processed' => $idx, 'total' => $totalRecords]);
                continue;
            }

            $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Importing Invoice #{$invNum}...", ['processed' => $idx, 'total' => $totalRecords]);

            $detailRes = $this->client->get("/invoices/{$zohoId}", [], [
                'module'         => 'invoices',
                'zoho_record_id' => $zohoId,
                'direction'      => 'FROM_ZOHO',
                'operation'      => 'GET_INVOICE_DETAIL',
            ]);

            $zohoInv  = !empty($detailRes['success']) ? ($detailRes['data']['invoice'] ?? $summary) : $summary;
            $applyRes = $this->applyZohoRecordToLocal($zohoInv, !$checkConflicts);
            $act      = $applyRes['action'] ?? 'SKIPPED';
            if ($act === 'CREATED') {
                $stats['created_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Created Invoice #{$invNum}", ['action' => 'CREATED']);
            } elseif ($act === 'UPDATED') {
                $stats['updated_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Updated Invoice #{$invNum}", ['action' => 'UPDATED']);
            } elseif ($act === 'CONFLICT') {
                $stats['conflict_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Conflict on Invoice #{$invNum}", ['action' => 'CONFLICT']);
            } elseif ($act === 'FAILED') {
                $stats['failed_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Failed Invoice #{$invNum}: " . ($applyRes['message'] ?? 'Error'), ['action' => 'FAILED']);
            } else {
                $stats['skipped_count']++;
            }

            if (!empty($zohoInv['last_modified_time'])) {
                $latestModified = $zohoInv['last_modified_time'];
            }
        }

        $this->cursorModel->updateCursor('invoices', [
            'last_zoho_modified_time' => $latestModified ?: date('Y-m-d\TH:i:sO'),
            'last_full_sync_at'       => date('Y-m-d H:i:s'),
        ]);

        return array_merge(['success' => true], $stats);
    }

    public function applyZohoRecordToLocal(array $zohoInv, bool $forceOverwrite = false): array
    {
        $zohoId = (string) ($zohoInv['invoice_id'] ?? '');
        if ($zohoId === '') {
            return ['success' => false, 'action' => 'FAILED', 'message' => 'Missing Zoho invoice_id'];
        }

        $mapping  = $this->mappingModel->findByZoho('invoices', $zohoId);
        $localInv = null;

        if ($mapping) {
            $localInv = $this->invoiceModel->getInvoiceById((int) $mapping['local_record_id']);
        }
        if (!$localInv && !empty($zohoInv['invoice_number'])) {
            $found = $this->invoiceModel->where('invoice_number', trim($zohoInv['invoice_number']))->first();
            if ($found) {
                $localInv = $this->invoiceModel->getInvoiceById((int) $found['id']);
            }
        }

        $normalizedZoho = $this->normalizeZohoInvoice($zohoInv);

        if ($localInv && !$forceOverwrite && $mapping) {
            $localId         = (int) $localInv['id'];
            $normalizedLocal = $this->normalizeLocalInvoice($localInv, $localInv['items'] ?? []);

            $eval = $this->conflictService->evaluate(
                'invoices',
                $localId,
                $zohoId,
                $localInv['invoice_number'] ?? $zohoId,
                $normalizedLocal,
                $normalizedZoho,
                $localInv['updated_at'] ?? null,
                $zohoInv['last_modified_time'] ?? null,
                $mapping
            );

            if ($eval['action'] === 'NO_CHANGE') {
                return ['success' => true, 'action' => 'SKIPPED', 'local_record_id' => $localId];
            }
            if ($eval['action'] === 'CONFLICT') {
                return ['success' => false, 'action' => 'CONFLICT', 'local_record_id' => $localId, 'conflict_id' => $eval['conflict_id']];
            }
            if ($eval['action'] === 'APPLY_LOCAL') {
                $this->pushToZoho($localId, 'UPDATE');
                return ['success' => true, 'action' => 'UPDATED', 'local_record_id' => $localId];
            }
        }

        $localCustomerId = $this->ensureLocalCustomerId((string) ($zohoInv['customer_id'] ?? ''), $zohoInv['customer_name'] ?? null);
        if (!$localCustomerId) {
            return ['success' => false, 'action' => 'FAILED', 'message' => 'Could not resolve local customer for Zoho Invoice ' . $zohoId];
        }

        return ZohoSyncContext::runAsZoho(function () use ($zohoInv, $zohoId, $localInv, $localCustomerId, $normalizedZoho) {
            $companyState  = $this->taxMapper->getCompanyStateCode();
            $placeOfSupply = strtoupper(trim((string) ($zohoInv['place_of_supply'] ?? $companyState)));
            $isInterState  = ($placeOfSupply !== '' && $placeOfSupply !== $companyState) ? 1 : 0;

            $taxTotal  = (float) ($zohoInv['tax_total'] ?? 0);
            $cgstTotal = $isInterState ? 0.00 : round($taxTotal / 2, 2);
            $sgstTotal = $isInterState ? 0.00 : round($taxTotal - $cgstTotal, 2);
            $igstTotal = $isInterState ? round($taxTotal, 2) : 0.00;

            $total   = (float) ($zohoInv['total'] ?? 0);
            $balance = (float) ($zohoInv['balance'] ?? 0);
            $paid    = max(0.00, round($total - $balance, 2));

            $zohoStatus = strtolower((string) ($zohoInv['status'] ?? 'sent'));
            $statusMap  = [
                'draft'          => 'Draft',
                'sent'           => 'Open',
                'viewed'         => 'Open',
                'unpaid'         => 'Open',
                'overdue'        => 'Overdue',
                'paid'           => 'Paid',
                'partially_paid' => 'Partially Paid',
                'void'           => 'Void',
            ];
            $localStatus = $statusMap[$zohoStatus] ?? 'Open';

            // Extract custom fields from Zoho if present (e.g. cf_no_of_bales, cf_transport)
            $balesCount = null;
            if (isset($zohoInv['custom_field_hash']['cf_no_of_bales'])) {
                $balesCount = (int) $zohoInv['custom_field_hash']['cf_no_of_bales'];
            } elseif (!empty($zohoInv['custom_fields']) && is_array($zohoInv['custom_fields'])) {
                foreach ($zohoInv['custom_fields'] as $cf) {
                    if (($cf['api_name'] ?? '') === 'cf_no_of_bales' || stripos($cf['label'] ?? '', 'bale') !== false) {
                        $balesCount = (int) ($cf['value'] ?? null);
                        break;
                    }
                }
            }

            // Extract e-Way bill details from Zoho
            $ewbData   = $this->extractEwayBillData($zohoInv);
            $ewbNumber = $ewbData['ewaybill_number'] ?? null;

            $discountInfo = self::extractZohoDiscount($zohoInv);

            $invData = [
                'customer_id'      => $localCustomerId,
                'invoice_number'   => trim((string) ($zohoInv['invoice_number'] ?? ($localInv['invoice_number'] ?? $this->invoiceModel->generateInvoiceNumber()))),
                'invoice_date'     => $zohoInv['date'] ?? date('Y-m-d'),
                'due_date'         => $zohoInv['due_date'] ?? ($zohoInv['date'] ?? date('Y-m-d')),
                'reference_number' => $zohoInv['reference_number'] ?? null,
                'ewaybill_number'  => $ewbNumber ?? ($localInv['ewaybill_number'] ?? null),
                'packages_count'   => $balesCount ?? ($localInv['packages_count'] ?? ($localInv['bales_count'] ?? null)),
                'bales_count'      => $balesCount ?? ($localInv['bales_count'] ?? null),
                'status'           => $localStatus,
                'is_inter_state'   => $isInterState,
                'subtotal'         => (float) ($zohoInv['sub_total'] ?? 0),
                'discount_amount'  => $discountInfo['discount_amount'],
                'discount_type'    => $discountInfo['discount_type'],
                'shipping_charge'  => (float) ($zohoInv['shipping_charge'] ?? 0),
                'cgst_amount'      => $cgstTotal,
                'sgst_amount'      => $sgstTotal,
                'igst_amount'      => $igstTotal,
                'tax_amount'        => $taxTotal,
                'roundoff_amount'   => ($invAdj = $this->extractZohoAdjustment($zohoInv))['roundoff_amount'],
                'adjustment_label'  => $invAdj['adjustment_label'],
                'adjustment_amount' => $invAdj['adjustment_amount'],
                'total_amount'      => $total,
                'paid_amount'      => $paid,
                'balance'          => $balance,
                'notes'            => $zohoInv['notes'] ?? null,
                'terms'            => $zohoInv['terms'] ?? null,
            ];

            if ($localInv) {
                $localId = (int) $localInv['id'];
                $this->invoiceModel->skipValidation(true)->update($localId, $invData);
                $this->itemModel->where('invoice_id', $localId)->delete();
                $action = 'UPDATED';
            } else {
                $localId = (int) $this->invoiceModel->skipValidation(true)->insert($invData, true);
                $action = 'CREATED';
            }

            foreach (($zohoInv['line_items'] ?? []) as $li) {
                $prodId   = $this->ensureLocalProductId($li['item_id'] ?? null, $li['name'] ?? null, $li['sku'] ?? null, (float) ($li['rate'] ?? 0), $li['hsn_or_sac'] ?? null);
                $taxRates = $this->taxMapper->extractLineTaxRates($li, (bool) $isInterState);
                $qty      = (float) ($li['quantity'] ?? 1);
                $rate     = (float) ($li['rate'] ?? 0);

                $desc = trim((string)($li['description'] ?? ''));
                if ($desc === '') {
                    $desc = trim((string)($li['name'] ?? ''));
                }

                $this->itemModel->insert([
                    'invoice_id'     => $localId,
                    'product_id'     => $prodId,
                    'description'    => $desc,
                    'hsn_code'       => $li['hsn_or_sac'] ?? null,
                    'quantity'       => $qty,
                    'rate'           => $rate,
                    'tax_percentage' => $taxRates['tax_percentage'],
                    'cgst_rate'      => $taxRates['cgst_rate'],
                    'sgst_rate'      => $taxRates['sgst_rate'],
                    'igst_rate'      => $taxRates['igst_rate'],
                    'amount'         => (float) ($li['item_total'] ?? ($qty * $rate)),
                ]);
            }

            // Post ledger entries for newly imported non-draft/non-void Zoho invoices
            if ($action === 'CREATED' && !in_array($localStatus, ['Draft', 'Void'], true)) {
                try {
                    $accountingModel = new AccountingModel();
                    $accountingModel->recordTransaction('invoice', $localId, $invData['invoice_date'], 'Zoho Invoice #' . $invData['invoice_number'], [
                        ['account_name' => 'Accounts Receivable', 'debit' => $total, 'credit' => 0],
                        ['account_name' => 'Sales Income', 'debit' => 0, 'credit' => round($total - $taxTotal, 2)],
                        ['account_name' => 'GST Payable', 'debit' => 0, 'credit' => $taxTotal],
                    ]);
                } catch (\Throwable $e) {
                    log_message('error', 'InvoiceSyncService ledger post error: ' . $e->getMessage());
                }
            }

            $updated         = $this->invoiceModel->getInvoiceById($localId);
            $normalizedLocal = $this->normalizeLocalInvoice($updated, $updated['items'] ?? []);

            // Synchronize e-Way Bill record if eway bill details exist in Zoho
            if (!empty($ewbNumber)) {
                $ewbData = $this->fetchFullEwayBillDetail($localId, $zohoInv, $ewbData);
                $this->syncEwayBillDetails($localId, $updated, $ewbData);
            }

            $this->saveMapping(
                $localId,
                $zohoId,
                $updated['invoice_number'],
                $normalizedLocal,
                $normalizedZoho,
                'FROM_ZOHO',
                $zohoInv['last_modified_time'] ?? null
            );

            // Automatically adjust invoice numbering sequence in settings if this pulled invoice has a higher sequence
            $this->adjustInvoiceSequenceAfterPull($updated['invoice_number'] ?? '');

            return [
                'success'         => true,
                'action'          => $action,
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
            ];
        });
    }

    /**
     * Find the Zoho Books estimate_id linked to a local invoice (via quotations.converted_to_invoice_id).
     */
    protected function resolveLinkedZohoEstimateId(int $invoiceId): ?string
    {
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('quotations')) {
                return null;
            }
            $q = $db->table('quotations')
                ->select('id, quotation_number, quotation_date')
                ->where('converted_to_invoice_id', $invoiceId)
                ->get()
                ->getRowArray();
            if (!$q) {
                return null;
            }
            $qId = (int) $q['id'];
            $mapping = $this->mappingModel->findByLocal('quotations', $qId);
            if ($mapping && !empty($mapping['zoho_record_id'])) {
                return (string) $mapping['zoho_record_id'];
            }
            if (!empty($q['quotation_number'])) {
                $foundId = $this->resolveUnmappedZohoIdByNumber(
                    'quotations',
                    $qId,
                    '/estimates',
                    ['estimate_number' => $q['quotation_number']],
                    'estimates',
                    'estimate_id',
                    (string) ($q['quotation_date'] ?? '')
                );
                if (!empty($foundId)) {
                    return (string) $foundId;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'InvoiceSyncService::resolveLinkedZohoEstimateId error: ' . $e->getMessage());
        }

        return null;
    }

    protected function buildZohoPayload(array $invoice, array $items, string $zohoCustomerId): array
    {
        $isInterState  = !empty($invoice['is_inter_state']);
        $placeOfSupply = $this->resolveCustomerPlaceOfSupply((int) $invoice['customer_id'], $isInterState);

        $lineItems = [];
        foreach ($items as $item) {
            $zohoItemId = $this->ensureZohoItemId(!empty($item['product_id']) ? (int) $item['product_id'] : null);
            $taxPct     = (float) ($item['tax_percentage'] ?? 0);
            $zohoTaxId  = $this->taxMapper->resolveZohoTaxId($taxPct, $isInterState);

            $li = [
                'description' => (string) ($item['description'] ?? ''),
                'quantity'    => (float) ($item['quantity'] ?? 1),
                'rate'        => round((float) ($item['rate'] ?? 0), 2),
            ];
            if ($zohoItemId) {
                $li['item_id'] = $zohoItemId;
            } else {
                $li['name'] = (string) ($item['description'] ?: 'Invoice Item');
            }
            if (!empty($item['hsn_code'])) {
                $li['hsn_or_sac'] = trim((string) $item['hsn_code']);
            }
            if ($zohoTaxId) {
                $li['tax_id'] = $zohoTaxId;
            }
            $lineItems[] = $li;
        }

        $discountVal = (float) ($invoice['discount_amount'] ?? 0);
        $discountStr = ($invoice['discount_type'] ?? 'Fixed') === 'Percentage'
            ? $discountVal . '%'
            : round($discountVal, 2);

        $payload = [
            'customer_id'             => $zohoCustomerId,
            'invoice_number'          => $invoice['invoice_number'],
            'date'                    => $invoice['invoice_date'],
            'due_date'                => $invoice['due_date'] ?: $invoice['invoice_date'],
            'place_of_supply'         => $placeOfSupply,
            'reference_number'        => (string) ($invoice['reference_number'] ?? ''),
            'line_items'              => $lineItems,
            'discount'                => $discountStr,
            'is_discount_before_tax'  => true,
            'discount_type'           => 'entity_level',
            'shipping_charge'         => round((float) ($invoice['shipping_charge'] ?? 0), 2),
            'adjustment'              => ($invPushAdj = $this->buildZohoAdjustment($invoice))['adjustment'],
            'adjustment_description'  => $invPushAdj['adjustment_description'],
            'notes'                   => (string) ($invoice['notes'] ?? ''),
            'terms'                   => (string) ($invoice['terms'] ?? ''),
        ];

        // Zoho Books Custom Fields mapping (e.g. cf_no_of_bales)
        // Transport field is kept in local app only and not passed to Zoho Books invoices.
        $customFields = [];
        $balesCount = !empty($invoice['bales_count']) ? (int) $invoice['bales_count'] : (!empty($invoice['packages_count']) ? (int) $invoice['packages_count'] : null);
        if ($balesCount !== null) {
            $customFields[] = [
                'api_name' => 'cf_no_of_bales',
                'value'    => (int) $balesCount,
            ];
        }

        if (!empty($customFields)) {
            $payload['custom_fields'] = $customFields;
        }

        return $payload;
    }

    public function normalizeLocalInvoice(array $inv, array $items): array
    {
        $normalizedItems = [];
        foreach ($items as $item) {
            $normalizedItems[] = [
                'product_id'     => (int) ($item['product_id'] ?? 0),
                'description'    => trim((string) ($item['description'] ?? '')),
                'hsn_code'       => trim((string) ($item['hsn_code'] ?? '')),
                'quantity'       => round((float) ($item['quantity'] ?? 0), 2),
                'rate'           => round((float) ($item['rate'] ?? 0), 2),
                'tax_percentage' => round((float) ($item['tax_percentage'] ?? 0), 2),
            ];
        }

        $localSubtotal = (float) ($inv['subtotal'] ?? 0);
        $localDiscVal  = (float) ($inv['discount_amount'] ?? 0);
        $localDiscType = (string) ($inv['discount_type'] ?? 'Fixed');
        $effectiveDisc = ($localDiscType === 'Percentage')
            ? round(($localSubtotal * $localDiscVal) / 100, 2)
            : round($localDiscVal, 2);

        return [
            'customer_id'      => (int) ($inv['customer_id'] ?? 0),
            'invoice_number'   => trim((string) ($inv['invoice_number'] ?? '')),
            'date'             => (string) ($inv['invoice_date'] ?? ''),
            'due_date'         => (string) ($inv['due_date'] ?? ''),
            'reference_number' => (string) ($inv['reference_number'] ?? ''),
            'is_inter_state'   => !empty($inv['is_inter_state']) ? 1 : 0,
            'subtotal'         => round($localSubtotal, 2),
            'discount_amount'  => $effectiveDisc,
            'shipping_charge'  => round((float) ($inv['shipping_charge'] ?? 0), 2),
            'roundoff_amount'  => round((float) ($inv['roundoff_amount'] ?? 0), 2),
            'tax_amount'       => round((float) ($inv['tax_amount'] ?? 0), 2),
            'total_amount'     => round((float) ($inv['total_amount'] ?? 0), 2),
            'bales_count'      => (int) ($inv['bales_count'] ?? $inv['packages_count'] ?? 0),
            'notes'            => (string) ($inv['notes'] ?? ''),
            'terms'            => (string) ($inv['terms'] ?? ''),
            'items'            => $normalizedItems,
            'is_draft'         => (($inv['status'] ?? '') === 'Draft') ? 1 : 0,
        ];
    }

    public function normalizeZohoInvoice(array $z): array
    {
        return [
            'invoice_number'  => trim((string) ($z['invoice_number'] ?? '')),
            'date'            => (string) ($z['date'] ?? ''),
            'due_date'        => (string) ($z['due_date'] ?? ''),
            'subtotal'        => round((float) ($z['sub_total'] ?? 0), 2),
            'discount_amount' => round((float) ($z['discount_total'] ?? $z['discount'] ?? 0), 2),
            'tax_amount'      => round((float) ($z['tax_total'] ?? 0), 2),
            'total_amount'    => round((float) ($z['total'] ?? 0), 2),
            'items_count'     => isset($z['line_items']) && is_array($z['line_items']) ? count($z['line_items']) : 0,
            'is_draft'        => (strtolower((string) ($z['status'] ?? '')) === 'draft') ? 1 : 0,
        ];
    }

    /**
     * Pull a single invoice's details and line items directly from Zoho Books.
     * Guaranteed to populate line items and updated metadata locally.
     */
    public function pullSingleInvoiceFromZoho(int $localInvoiceId): array
    {
        $mapping = $this->mappingModel->findByLocal('invoices', $localInvoiceId);
        $zohoId  = !empty($mapping['zoho_record_id']) ? (string) $mapping['zoho_record_id'] : '';

        if ($zohoId === '') {
            // Check if we can find mapping by invoice number
            $inv = $this->invoiceModel->find($localInvoiceId);
            if ($inv && !empty($inv['invoice_number'])) {
                $byNum = $this->mappingModel->where('module', 'invoices')
                    ->where('zoho_record_number', trim($inv['invoice_number']))
                    ->first();
                if ($byNum && !empty($byNum['zoho_record_id'])) {
                    $zohoId = (string) $byNum['zoho_record_id'];
                }
            }
        }

        if ($zohoId === '') {
            return ['success' => false, 'message' => "No Zoho mapping found for local invoice #{$localInvoiceId}."];
        }

        $detailRes = $this->client->get("/invoices/{$zohoId}", [], [
            'module'         => 'invoices',
            'local_record_id'=> $localInvoiceId,
            'zoho_record_id' => $zohoId,
            'direction'      => 'FROM_ZOHO',
            'operation'      => 'GET_SINGLE_INVOICE_DETAIL',
        ]);

        if (empty($detailRes['success']) || empty($detailRes['data']['invoice'])) {
            return [
                'success' => false,
                'message' => $detailRes['message'] ?? 'Failed to fetch invoice details from Zoho Books.',
            ];
        }

        $zohoInv = $detailRes['data']['invoice'];
        return $this->applyZohoRecordToLocal($zohoInv, true);
    }

    /**
     * Pull only e-Way Bill details from Zoho Books for an existing local invoice.
     */
    public function pullEwayBillForInvoice(int $localId): array
    {
        $invoice = $this->invoiceModel->getInvoiceById($localId);
        if (!$invoice) {
            return ['success' => false, 'message' => 'Invoice not found.'];
        }

        $mapping = $this->mappingModel->findByLocal('invoices', $localId);
        $zohoId  = $mapping['zoho_record_id'] ?? '';

        if ($zohoId === '') {
            $invNum = trim((string) ($invoice['invoice_number'] ?? ''));
            if ($invNum !== '') {
                $searchRes = $this->client->get('/invoices', ['invoice_number' => $invNum], [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'direction'       => 'FROM_ZOHO',
                    'operation'       => 'SEARCH_BY_NUMBER',
                ]);
                if (!empty($searchRes['success']) && !empty($searchRes['data']['invoices'])) {
                    foreach ($searchRes['data']['invoices'] as $item) {
                        if (strcasecmp((string) ($item['invoice_number'] ?? ''), $invNum) === 0) {
                            $zohoId = (string) ($item['invoice_id'] ?? '');
                            break;
                        }
                    }
                }
            }
        }

        if ($zohoId === '') {
            return [
                'success' => false,
                'message' => "Invoice #{$invoice['invoice_number']} is not synced/found in Zoho Books.",
            ];
        }

        $detailRes = $this->client->get("/invoices/{$zohoId}", [], [
            'module'          => 'invoices',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'direction'       => 'FROM_ZOHO',
            'operation'       => 'PULL_EWAYBILL',
        ]);

        if (empty($detailRes['success']) || empty($detailRes['data']['invoice'])) {
            return [
                'success' => false,
                'message' => $detailRes['message'] ?? 'Failed to fetch invoice details from Zoho Books.',
            ];
        }

        $zohoInv = $detailRes['data']['invoice'];
        $ewbData = $this->extractEwayBillData($zohoInv);

        if (empty($ewbData['ewaybill_number'])) {
            return [
                'success' => false,
                'message' => "No e-Way Bill found in Zoho Books for Invoice #{$invoice['invoice_number']}.",
            ];
        }

        // Fetch full e-Way Bill details (Part-A & Part-B) from Zoho if ewaybill_id is available
        $ewbData = $this->fetchFullEwayBillDetail($localId, $zohoInv, $ewbData);

        $this->invoiceModel->skipValidation(true)->update($localId, [
            'ewaybill_number' => $ewbData['ewaybill_number'],
        ]);
        $this->syncEwayBillDetails($localId, $invoice, $ewbData);

        return [
            'success'         => true,
            'ewaybill_number' => $ewbData['ewaybill_number'],
            'message'         => "Pulled e-Way Bill #{$ewbData['ewaybill_number']} (Part-A & Part-B) from Zoho Books.",
        ];
    }

    /**
     * Save e-Way Bill details in Zoho Books (without NIC generation) and record locally.
     */
    public function saveEwayBillToZoho(int $localId, array $input): array
    {
        $invoice = $this->invoiceModel->getInvoiceById($localId);
        if (!$invoice) {
            return ['success' => false, 'message' => 'Invoice not found.'];
        }

        $mapping = $this->mappingModel->findByLocal('invoices', $localId);
        $zohoId  = $mapping['zoho_record_id'] ?? '';

        if ($zohoId === '') {
            $invNum = trim((string) ($invoice['invoice_number'] ?? ''));
            if ($invNum !== '') {
                $searchRes = $this->client->get('/invoices', ['invoice_number' => $invNum], [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'direction'       => 'FROM_ZOHO',
                    'operation'       => 'SEARCH_BY_NUMBER',
                ]);
                if (!empty($searchRes['success']) && !empty($searchRes['data']['invoices'])) {
                    foreach ($searchRes['data']['invoices'] as $item) {
                        if (strcasecmp((string) ($item['invoice_number'] ?? ''), $invNum) === 0) {
                            $zohoId = (string) ($item['invoice_id'] ?? '');
                            break;
                        }
                    }
                }
            }
        }

        if ($zohoId === '') {
            return [
                'success' => false,
                'message' => "Invoice #{$invoice['invoice_number']} is not synced/found in Zoho Books.",
            ];
        }

        $modeMap = ['1' => 'road', 'road' => 'road', '2' => 'rail', 'rail' => 'rail', '3' => 'air', 'air' => 'air', '4' => 'ship', 'ship' => 'ship'];
        $rawMode = strtolower(trim((string) ($input['transport_mode'] ?? 'road')));
        $zohoMode = $modeMap[$rawMode] ?? 'road';

        $payload = [
            'entity_type'         => 'invoice',
            'entity_id'           => $zohoId,
            'transportation_mode' => $zohoMode,
            'distance'            => (int) ($input['distance_km'] ?? 0),
        ];

        if (!empty($input['vehicle_number'])) {
            $payload['vehicle_number'] = strtoupper(trim((string) $input['vehicle_number']));
            $payload['vehicle_type']   = (($input['vehicle_type'] ?? '') === 'Over Dimensional Cargo') ? 'over_dimensional_cargo' : 'regular';
        }
        if (!empty($input['transporter_id']) && ctype_digit(trim((string) $input['transporter_id']))) {
            $payload['transporter_id'] = trim((string) $input['transporter_id']);
        }
        if (!empty($input['transporter_name'])) {
            $payload['transporter_name'] = trim((string) $input['transporter_name']);
        }
        if (!empty($input['transporter_gstin'])) {
            $payload['transporter_registration_id'] = strtoupper(trim((string) $input['transporter_gstin']));
        }
        if (!empty($input['transporter_doc_number'])) {
            $payload['transporter_document_number'] = trim((string) $input['transporter_doc_number']);
        }
        if (!empty($input['transporter_doc_date'])) {
            $payload['transporter_document_date'] = trim((string) $input['transporter_doc_date']);
        }

        $res = $this->client->post('/ewaybills', $payload, [], [
            'module'          => 'invoices',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'direction'       => 'TO_ZOHO',
            'operation'       => 'CREATE_EWAYBILL',
        ]);

        // If Zoho rejects transporter_id (stale/unmatched ID), retry without transporter_id using name/GSTIN
        if (empty($res['success']) && !empty($payload['transporter_id']) && stripos((string) ($res['message'] ?? ''), 'transporter_id') !== false) {
            unset($payload['transporter_id']);
            $res = $this->client->post('/ewaybills', $payload, [], [
                'module'          => 'invoices',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'direction'       => 'TO_ZOHO',
                'operation'       => 'CREATE_EWAYBILL',
            ]);
        }

        if (empty($res['success'])) {
            return [
                'success' => false,
                'message' => $res['message'] ?? 'Failed to save e-Way Bill details in Zoho Books.',
            ];
        }

        $zohoEwb = $res['data']['ewaybill'] ?? ($res['data']['eway_bill'] ?? []);
        $ewbNumber = !empty($zohoEwb['ewaybill_number']) ? trim((string) $zohoEwb['ewaybill_number']) : null;
        $zohoEwbId = !empty($zohoEwb['ewaybill_id']) ? (string) $zohoEwb['ewaybill_id'] : null;

        $ewayModel   = new \App\Models\EwayBillModel();
        $existingEwb = $ewayModel->where('document_type', 'invoice')
            ->where('document_id', $localId)
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->orderBy('id', 'DESC')
            ->first();
        if (!$existingEwb) {
            $existingEwb = $ewayModel->where('document_type', 'invoice')
                ->where('document_id', $localId)
                ->orderBy('id', 'DESC')
                ->first();
        }

        $localData = [
            'document_type'               => 'invoice',
            'document_id'                 => $localId,
            'document_number'             => $invoice['invoice_number'],
            'document_date'               => $invoice['invoice_date'],
            'zoho_ewaybill_id'            => $zohoEwbId,
            'ewaybill_number'             => $ewbNumber,
            'status'                      => $ewbNumber ? 'generated' : 'draft',
            'error_message'               => null,
            'supply_type'                 => $input['supply_type'] ?? 'Outward',
            'sub_supply_type'             => $input['sub_supply_type'] ?? 'Supply',
            'transaction_type'            => $input['transaction_type'] ?? 'Regular',
            'transport_mode'              => ucfirst($zohoMode),
            'distance_km'                 => (int) ($input['distance_km'] ?? 0),
            'transporter_id'              => !empty($input['transporter_id']) ? (string) $input['transporter_id'] : null,
            'transporter_name'            => !empty($input['transporter_name']) ? (string) $input['transporter_name'] : null,
            'transporter_registration_id' => !empty($input['transporter_gstin']) ? strtoupper((string) $input['transporter_gstin']) : null,
            'transporter_doc_number'      => !empty($input['transporter_doc_number']) ? (string) $input['transporter_doc_number'] : null,
            'transporter_doc_date'        => !empty($input['transporter_doc_date']) ? (string) $input['transporter_doc_date'] : null,
            'vehicle_number'              => !empty($input['vehicle_number']) ? strtoupper((string) $input['vehicle_number']) : null,
            'vehicle_type'                => $input['vehicle_type'] ?? 'Regular',
            'from_place'                  => $input['from_place'] ?? null,
            'from_state_code'             => $this->resolveGstStateCode($input['from_state_code'] ?? null),
            'from_pincode'                => $input['from_pincode'] ?? null,
            'to_place'                    => $input['to_place'] ?? null,
            'to_state_code'               => $this->resolveGstStateCode($input['to_state_code'] ?? null),
            'to_pincode'                  => $input['to_pincode'] ?? null,
            'total_amount'                => $invoice['total_amount'],
            'cgst_amount'                 => $invoice['cgst_amount'],
            'sgst_amount'                 => $invoice['sgst_amount'],
            'igst_amount'                 => $invoice['igst_amount'],
            'last_sync_at'                => date('Y-m-d H:i:s'),
        ];

        if ($existingEwb) {
            $ewayModel->update($existingEwb['id'], $localData);
            $localEwbId = (int) $existingEwb['id'];
        } else {
            $ewayModel->insert($localData);
            $localEwbId = (int) $ewayModel->getInsertID();
        }

        if ($ewbNumber) {
            $this->invoiceModel->skipValidation(true)->update($localId, ['ewaybill_number' => $ewbNumber]);
        }

        return [
            'success'      => true,
            'eway_bill_id' => $localEwbId,
            'message'      => 'e-Way Bill details saved in Zoho Books.',
        ];
    }

    protected function firstNonEmpty(...$values): ?string
    {
        foreach ($values as $val) {
            if ($val === null || is_array($val) || is_object($val)) {
                continue;
            }
            $s = trim((string) $val);
            if ($s !== '') {
                return $s;
            }
        }
        return null;
    }

    protected function fetchFullEwayBillDetail(int $localId, array $zohoInv, array $ewbData): array
    {
        $ewbId = $ewbData['ewaybill_id'] ?? null;
        if (empty($ewbId) && !empty($ewbData['ewaybill_number'])) {
            try {
                $listRes = $this->client->get('/ewaybills', ['ewaybill_number' => $ewbData['ewaybill_number']], [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'direction'       => 'FROM_ZOHO',
                    'operation'       => 'LIST_EWAYBILL_LOOKUP',
                ]);
                if (!empty($listRes['success'])) {
                    $list = $listRes['data']['ewaybills'] ?? ($listRes['data']['eway_bills'] ?? []);
                    if (is_array($list) && !empty($list[0]['ewaybill_id'])) {
                        $ewbId = $list[0]['ewaybill_id'];
                    }
                }
            } catch (\Throwable $e) {
                // Ignore lookup failure
            }
        }

        if (!empty($ewbId)) {
            try {
                $ewbDetailRes = $this->client->get("/ewaybills/{$ewbId}", [], [
                    'module'          => 'invoices',
                    'local_record_id' => $localId,
                    'zoho_record_id'  => (string) $ewbId,
                    'direction'       => 'FROM_ZOHO',
                    'operation'       => 'PULL_EWAYBILL_DETAIL',
                ]);
                if (!empty($ewbDetailRes['success'])) {
                    $zohoEwbDetail = $ewbDetailRes['data']['ewaybill'] ?? ($ewbDetailRes['data']['eway_bill'] ?? []);
                    if (is_array($zohoEwbDetail) && !empty($zohoEwbDetail)) {
                        return $this->extractEwayBillData($zohoInv, $zohoEwbDetail);
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', "Failed fetching full e-Way Bill detail {$ewbId}: " . $e->getMessage());
            }
        }

        return $ewbData;
    }

    protected function extractEwayBillData(array $zohoInv, array $zohoEwbDetail = []): array
    {
        $zohoEwaybillNumber = !empty($zohoInv['ewaybill_number']) ? trim((string) $zohoInv['ewaybill_number']) : null;
        $zohoEwbDetails     = !empty($zohoInv['eway_bill_details']) && is_array($zohoInv['eway_bill_details']) ? $zohoInv['eway_bill_details'] : [];
        $zohoEwbList        = !empty($zohoInv['ewaybills']) && is_array($zohoInv['ewaybills']) ? $zohoInv['ewaybills'] : [];

        $firstListEwb = [];
        foreach ($zohoEwbList as $ewbItem) {
            if (is_array($ewbItem) && !empty($ewbItem['ewaybill_number'])) {
                $firstListEwb = $ewbItem;
                break;
            }
        }

        // Merge sources in priority order: invoice list item < invoice eway_bill_details < dedicated ewaybill detail
        $merged = array_merge($firstListEwb, $zohoEwbDetails, $zohoEwbDetail);

        $ewbNumber = $this->firstNonEmpty($zohoEwaybillNumber, $merged['ewaybill_number'] ?? null);
        $ewbId     = $this->firstNonEmpty($merged['ewaybill_id'] ?? null, $zohoInv['ewaybill_id'] ?? null);
        $ewbExpiry = $this->firstNonEmpty($merged['ewaybill_expiry_date'] ?? null, $merged['valid_until'] ?? null, $merged['expiry_date'] ?? null);
        $ewbDate   = $this->firstNonEmpty($merged['ewaybill_date'] ?? null, $merged['generated_date'] ?? null);
        $ewbStatus = $this->firstNonEmpty($merged['ewaybill_status'] ?? null, $merged['status'] ?? null);

        $dispatchAddr     = is_array($merged['dispatch_from_address'] ?? null) ? $merged['dispatch_from_address'] : [];
        $shipAddr         = is_array($merged['shipping_address'] ?? null) ? $merged['shipping_address'] : (is_array($zohoInv['shipping_address'] ?? null) ? $zohoInv['shipping_address'] : []);
        $billAddr         = is_array($zohoInv['billing_address'] ?? null) ? $zohoInv['billing_address'] : [];
        $destAddr         = !empty($shipAddr) ? $shipAddr : $billAddr;
        $transportDetails = is_array($merged['transport_details'] ?? null) ? $merged['transport_details'] : [];

        $vehList  = !empty($merged['vehicle_details']) && is_array($merged['vehicle_details'])
            ? $merged['vehicle_details']
            : (!empty($merged['vehicle_list_details']) && is_array($merged['vehicle_list_details']) ? $merged['vehicle_list_details'] : []);
        $firstVeh = is_array($vehList[0] ?? null) ? $vehList[0] : [];
        $lastVeh  = !empty($vehList) && is_array(end($vehList)) ? end($vehList) : $firstVeh;

        $modeMap = [
            '1' => 'Road', 'road' => 'Road',
            '2' => 'Rail', 'rail' => 'Rail',
            '3' => 'Air',  'air' => 'Air',
            '4' => 'Ship', 'ship' => 'Ship',
        ];
        $rawMode = strtolower((string) ($this->firstNonEmpty(
            $merged['transportation_mode'] ?? null,
            $merged['transport_mode'] ?? null,
            $lastVeh['transportation_mode'] ?? null,
            $lastVeh['transport_mode'] ?? null,
            $transportDetails['transportation_mode'] ?? null,
            $transportDetails['transport_mode'] ?? null
        ) ?? ''));
        $transportMode = $modeMap[$rawMode] ?? ($rawMode !== '' ? ucfirst($rawMode) : null);

        $fromStateRaw = $this->firstNonEmpty(
            $merged['from_state_code'] ?? null,
            $lastVeh['from_state'] ?? null,
            $firstVeh['from_state'] ?? null,
            $dispatchAddr['state_code'] ?? null,
            $dispatchAddr['state'] ?? null,
            get_setting('company_state_code', '33')
        );
        $toStateRaw = $this->firstNonEmpty(
            $merged['ship_to_state_code'] ?? null,
            $merged['to_state_code'] ?? null,
            $destAddr['state_code'] ?? null,
            $destAddr['state'] ?? null,
            $zohoInv['place_of_supply'] ?? null
        );

        $normalizedVehicles = [];
        foreach ($vehList as $vRow) {
            if (!is_array($vRow)) {
                continue;
            }
            $vModeRaw = strtolower((string) ($this->firstNonEmpty($vRow['transportation_mode'] ?? null, $vRow['transport_mode'] ?? null, $vRow['trans_mode'] ?? null) ?? ''));
            $vMode    = $modeMap[$vModeRaw] ?? ($vModeRaw !== '' ? ucfirst($vModeRaw) : ($transportMode ?: 'Road'));
            $vNo      = $this->firstNonEmpty($vRow['vehicle_number'] ?? null, $vRow['vehicle_no'] ?? null);
            $vDocNo   = $this->firstNonEmpty($vRow['transporter_document_number'] ?? null, $vRow['transporter_doc_number'] ?? null, $vRow['document_number'] ?? null, $vRow['lr_number'] ?? null);
            $vDocDt   = $this->firstNonEmpty($vRow['transporter_document_date'] ?? null, $vRow['transporter_doc_date'] ?? null, $vRow['document_date'] ?? null);
            $vFrom    = $this->firstNonEmpty($vRow['from_place'] ?? null, $merged['from_place'] ?? null, $dispatchAddr['city'] ?? null);
            $vState   = $this->resolveGstStateCode($this->firstNonEmpty($vRow['from_state'] ?? null, $vRow['from_state_code'] ?? null, $fromStateRaw));
            $vEntered = $this->firstNonEmpty($vRow['entered_date'] ?? null, $vRow['updated_time'] ?? null, $ewbDate);
            if ($vNo === null && $vDocNo === null) {
                continue;
            }
            $normalizedVehicles[] = [
                'transport_mode'         => $vMode,
                'vehicle_number'         => $vNo,
                'vehicle_type'           => $this->firstNonEmpty($vRow['vehicle_type'] ?? null),
                'from_place'             => $vFrom,
                'from_state_code'        => $vState,
                'transporter_doc_number' => $vDocNo,
                'transporter_doc_date'   => $vDocDt,
                'entered_date'           => $vEntered,
            ];
        }

        if (count($normalizedVehicles) > 1) {
            usort($normalizedVehicles, static function (array $a, array $b): int {
                $ta = strtotime((string) ($a['entered_date'] ?: ($a['transporter_doc_date'] ?? ''))) ?: 0;
                $tb = strtotime((string) ($b['entered_date'] ?: ($b['transporter_doc_date'] ?? ''))) ?: 0;
                return $ta <=> $tb;
            });
        }

        $flatVehicleNo = $this->firstNonEmpty($merged['vehicle_number'] ?? null, $lastVeh['vehicle_number'] ?? null, $firstVeh['vehicle_number'] ?? null, $transportDetails['vehicle_number'] ?? null);
        $flatDocNo     = $this->firstNonEmpty(
            $merged['transporter_document_number'] ?? null,
            $merged['transporter_doc_number'] ?? null,
            $lastVeh['transporter_document_number'] ?? null,
            $firstVeh['transporter_document_number'] ?? null,
            $transportDetails['transporter_document_number'] ?? null,
            $merged['document_number'] ?? null,
            $merged['lr_number'] ?? null
        );
        $flatDocDate = $this->firstNonEmpty(
            $merged['transporter_document_date'] ?? null,
            $merged['transporter_doc_date'] ?? null,
            $lastVeh['transporter_document_date'] ?? null,
            $firstVeh['transporter_document_date'] ?? null,
            $transportDetails['transporter_document_date'] ?? null,
            $merged['document_date'] ?? null
        );
        $flatFromPlace = $this->firstNonEmpty(
            $merged['from_place'] ?? null,
            $lastVeh['from_place'] ?? null,
            $firstVeh['from_place'] ?? null,
            $dispatchAddr['city'] ?? null,
            $dispatchAddr['place'] ?? null,
            get_setting('company_city', '')
        );

        if (empty($normalizedVehicles) && ($flatVehicleNo !== null || $flatDocNo !== null)) {
            $normalizedVehicles[] = [
                'transport_mode'         => $transportMode ?: 'Road',
                'vehicle_number'         => $flatVehicleNo,
                'vehicle_type'           => $this->firstNonEmpty($merged['vehicle_type'] ?? null, $lastVeh['vehicle_type'] ?? null, $firstVeh['vehicle_type'] ?? null),
                'from_place'             => $flatFromPlace,
                'from_state_code'        => $this->resolveGstStateCode($fromStateRaw),
                'transporter_doc_number' => $flatDocNo,
                'transporter_doc_date'   => $flatDocDate,
                'entered_date'           => $ewbDate,
            ];
        }

        return [
            'ewaybill_number'             => $ewbNumber,
            'ewaybill_id'                 => $ewbId,
            'expiry'                      => $ewbExpiry,
            'date'                        => $ewbDate,
            'status'                      => $ewbStatus,
            // Part-A
            'supply_type'                 => ucfirst((string) ($this->firstNonEmpty($merged['supply_type'] ?? null) ?? 'Outward')),
            'sub_supply_type'             => ucfirst((string) ($this->firstNonEmpty($merged['sub_supply_type'] ?? null) ?? 'Supply')),
            'transaction_type'            => $this->firstNonEmpty($merged['transaction_type'] ?? null),
            'distance_km'                 => $this->firstNonEmpty($merged['distance'] ?? null, $merged['distance_km'] ?? null),
            'from_place'                  => $flatFromPlace,
            'from_state_code'             => $this->resolveGstStateCode($fromStateRaw),
            'from_pincode'                => $this->firstNonEmpty($merged['from_pincode'] ?? null, $dispatchAddr['zip'] ?? null, get_setting('company_pincode', '')),
            'to_place'                    => $this->firstNonEmpty($merged['to_place'] ?? null, $destAddr['city'] ?? null),
            'to_state_code'               => $this->resolveGstStateCode($toStateRaw),
            'to_pincode'                  => $this->firstNonEmpty($merged['to_pincode'] ?? null, $destAddr['zip'] ?? null),
            // Part-B
            'transport_mode'              => $transportMode,
            'vehicle_number'              => $flatVehicleNo,
            'vehicle_type'                => $this->firstNonEmpty($merged['vehicle_type'] ?? null, $lastVeh['vehicle_type'] ?? null, $firstVeh['vehicle_type'] ?? null),
            'vehicle_details'             => $normalizedVehicles,
            'transporter_id'              => $this->firstNonEmpty($merged['transporter_id'] ?? null, $transportDetails['transporter_id'] ?? null),
            'transporter_name'            => $this->firstNonEmpty($merged['transporter_name'] ?? null, $lastVeh['transporter_name'] ?? null, $transportDetails['transporter_name'] ?? null),
            'transporter_registration_id' => $this->firstNonEmpty($merged['transporter_registration_id'] ?? null, $merged['transporter_gstin'] ?? null, $lastVeh['transporter_registration_id'] ?? null, $transportDetails['transporter_registration_id'] ?? null),
            'transporter_doc_number'      => $flatDocNo,
            'transporter_doc_date'        => $flatDocDate,
        ];
    }

    protected function resolveGstStateCode($value): ?string
    {
        $val = trim((string) ($value ?? ''));
        if ($val === '') {
            return null;
        }
        if (ctype_digit($val)) {
            return str_pad($val, 2, '0', STR_PAD_LEFT);
        }

        try {
            $stateModel = new \App\Models\StateModel();
            $row = $stateModel->groupStart()
                ->where('UPPER(state_code)', strtoupper($val))
                ->orWhere('LOWER(name)', strtolower($val))
                ->groupEnd()
                ->first();
            if (!empty($row['gst_state_code'])) {
                return str_pad((string) $row['gst_state_code'], 2, '0', STR_PAD_LEFT);
            }
        } catch (\Throwable $e) {
            // Fall through to returning raw value
        }

        return $val;
    }

    protected function syncEwayBillDetails(int $localId, array $invoiceRow, array $ewbData): void
    {
        $ewbNumber = $ewbData['ewaybill_number'] ?? null;
        if (empty($ewbNumber)) {
            return;
        }

        try {
            \App\Models\EwayBillModel::ensureVehicleDetailsColumn();
            $ewayModel   = new \App\Models\EwayBillModel();
            $existingEwb = $ewayModel->where('document_type', 'invoice')
                ->where('document_id', $localId)
                ->whereNotIn('status', ['cancelled', 'failed'])
                ->orderBy('id', 'DESC')
                ->first();
            if (!$existingEwb) {
                $existingEwb = $ewayModel->where('document_type', 'invoice')
                    ->where('document_id', $localId)
                    ->orderBy('id', 'DESC')
                    ->first();
            }

            $validUntil = null;
            if (!empty($ewbData['expiry'])) {
                $parsedTime = strtotime((string) $ewbData['expiry']);
                if ($parsedTime !== false) {
                    $validUntil = date('Y-m-d H:i:s', $parsedTime);
                }
            }

            $ewbDateFormatted = null;
            if (!empty($ewbData['date'])) {
                $parsedDate = strtotime((string) $ewbData['date']);
                if ($parsedDate !== false) {
                    $ewbDateFormatted = date('Y-m-d', $parsedDate);
                }
            }

            $hasPartB = !empty($ewbData['vehicle_details']) || !empty($ewbData['vehicle_number']) || !empty($ewbData['transporter_doc_number']);
            $rawZohoStatus = strtolower((string) ($ewbData['status'] ?? ''));
            if ($rawZohoStatus === 'cancelled') {
                $ewbStatusNormalized = 'cancelled';
            } elseif ($hasPartB) {
                $ewbStatusNormalized = 'generated';
            } else {
                $ewbStatusNormalized = 'part_a_generated';
            }

            $ewbPayload = [
                'ewaybill_number' => $ewbNumber,
                'status'          => $ewbStatusNormalized,
                'error_message'   => null,
                'last_sync_at'    => date('Y-m-d H:i:s'),
            ];
            if (!empty($ewbData['ewaybill_id'])) {
                $ewbPayload['zoho_ewaybill_id'] = (string) $ewbData['ewaybill_id'];
            }
            if ($validUntil) {
                $ewbPayload['valid_until'] = $validUntil;
            }
            if ($ewbDateFormatted) {
                $ewbPayload['ewaybill_date'] = $ewbDateFormatted;
            }

            // Map Part-A fields always; map Part-B fields only when Part-B is actually generated
            $partAFields = [
                'supply_type', 'sub_supply_type', 'transaction_type',
                'from_place', 'from_state_code', 'from_pincode',
                'to_place', 'to_state_code', 'to_pincode',
                'transporter_id', 'transporter_name', 'transporter_registration_id',
            ];
            foreach ($partAFields as $field) {
                if (!empty($ewbData[$field])) {
                    $ewbPayload[$field] = (string) $ewbData[$field];
                }
            }
            if ($hasPartB) {
                foreach (['transport_mode', 'vehicle_number', 'vehicle_type', 'transporter_doc_number'] as $field) {
                    if (!empty($ewbData[$field])) {
                        $ewbPayload[$field] = (string) $ewbData[$field];
                    }
                }
                if (!empty($ewbData['transporter_doc_date'])) {
                    $parsedDocDate = strtotime((string) $ewbData['transporter_doc_date']);
                    if ($parsedDocDate !== false) {
                        $ewbPayload['transporter_doc_date'] = date('Y-m-d', $parsedDocDate);
                    }
                }
                $ewbPayload['vehicle_details'] = !empty($ewbData['vehicle_details'])
                    ? json_encode($ewbData['vehicle_details'])
                    : null;
            } else {
                $ewbPayload['transport_mode']         = null;
                $ewbPayload['vehicle_number']         = null;
                $ewbPayload['vehicle_type']           = null;
                $ewbPayload['vehicle_details']        = null;
                $ewbPayload['transporter_doc_number'] = null;
                $ewbPayload['transporter_doc_date']   = null;
            }
            if (isset($ewbData['distance_km']) && $ewbData['distance_km'] !== '' && $ewbData['distance_km'] !== null) {
                $ewbPayload['distance_km'] = (int) $ewbData['distance_km'];
            }

            if ($existingEwb) {
                $ewayModel->update($existingEwb['id'], $ewbPayload);
            } else {
                $ewbPayload['document_type']   = 'invoice';
                $ewbPayload['document_id']     = $localId;
                $ewbPayload['document_number'] = $invoiceRow['invoice_number'];
                $ewbPayload['document_date']   = $invoiceRow['invoice_date'];
                $ewbPayload['total_amount']    = $invoiceRow['total_amount'];
                $ewbPayload['cgst_amount']     = $invoiceRow['cgst_amount'];
                $ewbPayload['sgst_amount']     = $invoiceRow['sgst_amount'];
                $ewbPayload['igst_amount']     = $invoiceRow['igst_amount'];
                $ewayModel->insert($ewbPayload);
            }
        } catch (\Throwable $e) {
            log_message('error', 'InvoiceSyncService e-Way Bill sync error: ' . $e->getMessage());
        }
    }

    /**
     * Ensure the invoice sequence setting stays at or above any newly pulled Zoho invoice number
     */
    protected function adjustInvoiceSequenceAfterPull(string $invoiceNumber): void
    {
        if (empty($invoiceNumber)) {
            return;
        }

        try {
            $settingModel = new \App\Models\SettingModel();
            $prefix = $settingModel->getSetting('invoice_prefix', 'INV-');
            $prefixEscaped = preg_quote($prefix, '/');

            if (preg_match('/^' . $prefixEscaped . '(\d+)$/', trim($invoiceNumber), $matches)) {
                $pulledNum = (int) $matches[1];
                $currentNext = (int) $settingModel->getSetting('invoice_next_number', '0');

                // If pulled invoice number is >= the current next number, advance next number to pulledNum + 1
                if ($pulledNum >= $currentNext) {
                    $settingModel->updateSetting('invoice_next_number', (string) ($pulledNum + 1));
                    log_message('info', "Adjusted invoice_next_number to " . ($pulledNum + 1) . " following Zoho pull of invoice {$invoiceNumber}");
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error adjusting invoice sequence after Zoho pull: ' . $e->getMessage());
        }
    }
}


