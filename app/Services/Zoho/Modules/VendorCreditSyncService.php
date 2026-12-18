<?php

namespace App\Services\Zoho\Modules;

use App\Models\VendorCreditItemModel;
use App\Models\VendorCreditModel;
use App\Services\Zoho\ZohoHashService;
use App\Services\Zoho\ZohoSyncContext;

class VendorCreditSyncService extends AbstractModuleSyncService
{
    protected VendorCreditModel $creditModel;
    protected VendorCreditItemModel $creditItemModel;

    public function __construct($client = null)
    {
        parent::__construct($client);
        $this->creditModel     = new VendorCreditModel();
        $this->creditItemModel = new VendorCreditItemModel();
    }

    public function getModuleName(): string
    {
        return 'vendor_credits';
    }

    public function pushToZoho(int $localId, string $operation = 'UPDATE'): array
    {
        $mapping = $this->mappingModel->findByLocal('vendor_credits', $localId);
        $credit  = $this->creditModel->find($localId);

        if ($operation === 'DELETE' || $operation === 'VOID' || !$credit) {
            if (!$mapping || empty($mapping['zoho_record_id'])) {
                return ['success' => true, 'message' => 'Vendor Credit was not synced to Zoho; nothing to delete.'];
            }
            $zohoId = $mapping['zoho_record_id'];
            $delRes = $this->client->delete("/vendorcredits/{$zohoId}", [], [
                'module'          => 'vendor_credits',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'DELETE',
            ]);
            if (!empty($delRes['success'])) {
                $this->mappingModel->markStatus('vendor_credits', $localId, 'DELETED_IN_ZOHO');
                return ['success' => true, 'message' => 'Vendor Credit deleted in Zoho Books.'];
            }
            $this->mappingModel->markStatus('vendor_credits', $localId, 'FAILED', $delRes['message'] ?? 'Delete failed');
            return $delRes;
        }

        $normalizedLocal = $this->normalizeLocalCredit($credit);

        if ($mapping && !empty($mapping['zoho_record_id']) && !empty($mapping['local_version_hash'])) {
            if (ZohoHashService::hash($normalizedLocal) === $mapping['local_version_hash'] && $mapping['sync_status'] === 'SYNCED') {
                return [
                    'success'        => true,
                    'skipped'        => true,
                    'zoho_record_id' => $mapping['zoho_record_id'],
                    'message'        => 'Vendor Credit unchanged since last sync.',
                ];
            }
        }

        $zohoVendorId = $this->ensureZohoVendorId((int) $credit['vendor_id']);
        if (empty($zohoVendorId)) {
            $msg = 'Unable to sync Vendor #' . $credit['vendor_id'] . ' to Zoho Books for Vendor Credit.';
            $this->mappingModel->markStatus('vendor_credits', $localId, 'FAILED', $msg);
            return ['success' => false, 'message' => $msg];
        }

        $zohoId    = $mapping['zoho_record_id'] ?? null;
        $metaCache = $this->taxMapper->ensureMetadataCache();
        $accId     = $metaCache['default_purchase_account_id'] ?? null;

        $refNo   = trim((string) ($credit['reference_no'] ?: ('VCN-' . str_pad((string) $localId, 4, '0', STR_PAD_LEFT))));
        $companyState = $this->taxMapper->getCompanyStateCode();
        $sourceState  = $this->resolveVendorSourceOfSupply((int) $credit['vendor_id'], false);

        $lineItem = [
            'description' => (string) ($credit['notes'] ?: 'Vendor Return / Credit Note'),
            'quantity'    => 1,
            'rate'        => round((float) ($credit['amount'] ?? 0), 2),
        ];
        if ($accId) {
            $lineItem['account_id'] = $accId;
        }

        $payload = [
            'vendor_id'             => $zohoVendorId,
            'vendor_credit_number'  => $refNo,
            'date'                  => !empty($credit['created_at']) ? date('Y-m-d', strtotime($credit['created_at'])) : date('Y-m-d'),
            'source_of_supply'      => $sourceState,
            'destination_of_supply' => $companyState,
            'line_items'            => [$lineItem],
            'notes'                 => (string) ($credit['notes'] ?? ''),
        ];

        $query = ['ignore_auto_number_generation' => 'true'];

        if (!empty($zohoId)) {
            $res = $this->client->put("/vendorcredits/{$zohoId}", $payload, $query, [
                'module'          => 'vendor_credits',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'UPDATE',
            ]);
        } else {
            $res = $this->client->post('/vendorcredits', $payload, $query, [
                'module'          => 'vendor_credits',
                'local_record_id' => $localId,
                'operation'       => 'CREATE',
            ]);
        }

        if (empty($res['success'])) {
            $this->mappingModel->markStatus('vendor_credits', $localId, 'FAILED', $res['message'] ?? 'Vendor Credit sync failed');
            return $res;
        }

        $zohoVc         = $res['data']['vendor_credit'] ?? [];
        $newZohoId      = (string) ($zohoVc['vendor_credit_id'] ?? $zohoId);
        $normalizedZoho = !empty($zohoVc) ? $this->normalizeZohoCredit($zohoVc) : $normalizedLocal;

        $this->saveMapping(
            $localId,
            $newZohoId,
            $refNo,
            $normalizedLocal,
            $normalizedZoho,
            'TO_ZOHO',
            $zohoVc['last_modified_time'] ?? null
        );

        return [
            'success'        => true,
            'zoho_record_id' => $newZohoId,
            'message'        => 'Vendor Credit synchronized to Zoho Books.',
        ];
    }

    public function pullFromZoho(bool $incremental = false, bool $checkConflicts = true): array
    {
        $query = [];
        if ($incremental) {
            $cursor = $this->cursorModel->getCursor('vendor_credits');
            if (!empty($cursor['last_zoho_modified_time'])) {
                $query['last_modified_time'] = $cursor['last_zoho_modified_time'];
            }
        }

        $listRes = $this->client->getAllPages('/vendorcredits', 'vendor_credits', $query, 50, [
            'module'    => 'vendor_credits',
            'direction' => 'FROM_ZOHO',
            'operation' => 'LIST_VENDOR_CREDITS',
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
        $this->emitProgress(15, "Retrieved {$totalRecords} vendor credit(s) from Zoho Books. Starting import...", ['total' => $totalRecords]);

        foreach ($listRes['records'] as $summary) {
            $idx++;
            $stats['total_processed']++;
            $vcNum = $summary['vendor_credit_number'] ?? ($summary['vendor_credit_id'] ?? $idx);
            $pct   = 15 + (int) round(($idx / max(1, $totalRecords)) * 80);
            $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Importing vendor credit #{$vcNum}...", ['processed' => $idx, 'total' => $totalRecords]);

            $applyRes = $this->applyZohoRecordToLocal($summary, !$checkConflicts);
            $act      = $applyRes['action'] ?? 'SKIPPED';
            if ($act === 'CREATED') {
                $stats['created_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Created vendor credit #{$vcNum}", ['action' => 'CREATED']);
            } elseif ($act === 'UPDATED') {
                $stats['updated_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Updated vendor credit #{$vcNum}", ['action' => 'UPDATED']);
            } elseif ($act === 'CONFLICT') {
                $stats['conflict_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Conflict on vendor credit #{$vcNum}", ['action' => 'CONFLICT']);
            } elseif ($act === 'FAILED') {
                $stats['failed_count']++;
                $this->emitProgress($pct, "[{$idx}/{$totalRecords}] Failed vendor credit #{$vcNum}: " . ($applyRes['message'] ?? 'Error'), ['action' => 'FAILED']);
            } else {
                $stats['skipped_count']++;
            }

            if (!empty($summary['last_modified_time'])) {
                $latestModified = $summary['last_modified_time'];
            }
        }

        $this->cursorModel->updateCursor('vendor_credits', [
            'last_zoho_modified_time' => $latestModified ?: date('Y-m-d\TH:i:sO'),
            'last_full_sync_at'       => date('Y-m-d H:i:s'),
        ]);

        return array_merge(['success' => true], $stats);
    }

    public function applyZohoRecordToLocal(array $zohoVc, bool $forceOverwrite = false): array
    {
        $zohoId = (string) ($zohoVc['vendor_credit_id'] ?? '');
        if ($zohoId === '') {
            return ['success' => false, 'action' => 'FAILED', 'message' => 'Missing Zoho vendor_credit_id'];
        }

        $mapping     = $this->mappingModel->findByZoho('vendor_credits', $zohoId);
        $localCredit = null;

        if ($mapping) {
            $localCredit = $this->creditModel->find((int) $mapping['local_record_id']);
        }
        if (!$localCredit && !empty($zohoVc['vendor_credit_number'])) {
            $localCredit = $this->creditModel->where('reference_no', trim($zohoVc['vendor_credit_number']))->first();
        }

        $normalizedZoho = $this->normalizeZohoCredit($zohoVc);

        if ($localCredit && !$forceOverwrite && $mapping) {
            $localId         = (int) $localCredit['id'];
            $normalizedLocal = $this->normalizeLocalCredit($localCredit);

            $eval = $this->conflictService->evaluate(
                'vendor_credits',
                $localId,
                $zohoId,
                $localCredit['reference_no'] ?? $zohoId,
                $normalizedLocal,
                $normalizedZoho,
                $localCredit['updated_at'] ?? null,
                $zohoVc['last_modified_time'] ?? null,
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

        $localVendorId = $this->ensureLocalVendorId((string) ($zohoVc['vendor_id'] ?? ''), $zohoVc['vendor_name'] ?? null);
        if (!$localVendorId) {
            return ['success' => false, 'action' => 'FAILED', 'message' => 'Could not resolve local vendor for Zoho Vendor Credit ' . $zohoId];
        }

        return ZohoSyncContext::runAsZoho(function () use ($zohoVc, $zohoId, $localCredit, $localVendorId, $normalizedZoho) {
            $total   = (float) ($zohoVc['total'] ?? 0);
            $balance = (float) ($zohoVc['balance'] ?? 0);
            $used    = (float) ($zohoVc['total_credits_used'] ?? max(0.0, round($total - $balance, 2)));

            $zohoStatus = strtolower((string) ($zohoVc['status'] ?? 'open'));
            if ($zohoStatus === 'closed' || $balance <= 0.009) {
                $status = 'Closed';
            } elseif ($zohoStatus === 'void') {
                $status = 'Void';
            } elseif ($zohoStatus === 'draft') {
                $status = 'Draft';
            } elseif ($used > 0) {
                $status = 'Partial';
            } else {
                $status = 'Open';
            }

            $localBillId = null;
            if (!empty($zohoVc['bill_id'])) {
                $billMap = $this->mappingModel->findByZoho('bills', (string) $zohoVc['bill_id']);
                if ($billMap) {
                    $localBillId = (int) $billMap['local_record_id'];
                }
            } elseif (!empty($zohoVc['bills_credited'][0]['bill_id'])) {
                $billMap = $this->mappingModel->findByZoho('bills', (string) $zohoVc['bills_credited'][0]['bill_id']);
                if ($billMap) {
                    $localBillId = (int) $billMap['local_record_id'];
                }
            }

            $creditDate = !empty($zohoVc['date']) ? $zohoVc['date'] : date('Y-m-d');

            $finData = $this->extractFinancialsFromZoho($zohoVc, $localVendorId);
            $vcData = array_merge([
                'vendor_id'        => $localVendorId,
                'credit_note_date' => $creditDate,
                'bill_id'          => $localBillId,
                'amount'           => $total,
                'used_amount'      => $used,
                'balance'          => $balance,
                'reference_no'     => trim((string) ($zohoVc['vendor_credit_number'] ?? ($localCredit['reference_no'] ?? ('VCN-' . substr($zohoId, -6))))),
                'notes'            => trim((string) ($zohoVc['notes'] ?? '')) ?: null,
                'status'           => $status,
            ], $finData);

            if ($localCredit) {
                $localId = (int) $localCredit['id'];
                $this->creditModel->update($localId, $vcData);
                $action = 'UPDATED';
            } else {
                $localId = (int) $this->creditModel->insert($vcData, true);
                $action = 'CREATED';
            }

            $updated         = $this->creditModel->find($localId);
            $normalizedLocal = $this->normalizeLocalCredit($updated);

            // Fetch full detail if line_items missing from list summary, then sync line items
            if (empty($zohoVc['line_items'])) {
                $detailRes = $this->client->get("/vendorcredits/{$zohoId}", [], [
                    'module'          => 'vendor_credits',
                    'local_record_id' => $localId,
                    'zoho_record_id'  => $zohoId,
                    'direction'       => 'FROM_ZOHO',
                    'operation'       => 'GET_VENDOR_CREDIT',
                ]);
                if (!empty($detailRes['success']) && !empty($detailRes['data']['vendor_credit'])) {
                    $zohoVc = $detailRes['data']['vendor_credit'];
                }
            }
            if (!empty($zohoVc['line_items'])) {
                $this->saveZohoLineItems($localId, $zohoVc['line_items']);
            }

            $this->saveMapping(
                $localId,
                $zohoId,
                $updated['reference_no'],
                $normalizedLocal,
                $normalizedZoho,
                'FROM_ZOHO',
                $zohoVc['last_modified_time'] ?? null
            );

            return [
                'success'         => true,
                'action'          => $action,
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
            ];
        });
    }

    public function pullSingleVendorCreditFromZoho(int $localId): array
    {
        $mapping = $this->mappingModel->findByLocal('vendor_credits', $localId);
        if (!$mapping || empty($mapping['zoho_record_id'])) {
            return ['success' => false, 'message' => 'Vendor credit is not mapped to Zoho Books.'];
        }

        $zohoId = (string) $mapping['zoho_record_id'];
        $res = $this->client->get("/vendorcredits/{$zohoId}", [], [
            'module'          => 'vendor_credits',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'direction'       => 'FROM_ZOHO',
            'operation'       => 'GET_VENDOR_CREDIT',
        ]);

        if (empty($res['success']) || empty($res['data']['vendor_credit'])) {
            return ['success' => false, 'message' => $res['message'] ?? 'Failed to fetch vendor credit from Zoho.'];
        }

        $zohoVc = $res['data']['vendor_credit'];
        $credit = $this->creditModel->find($localId);
        if ($credit) {
            $finData = $this->extractFinancialsFromZoho($zohoVc, (int) $credit['vendor_id']);
            $this->creditModel->update($localId, $finData);
        }
        if (!empty($zohoVc['line_items'])) {
            $this->saveZohoLineItems($localId, $zohoVc['line_items']);
        }

        return ['success' => true, 'items_count' => count($zohoVc['line_items'] ?? [])];
    }

    private function extractFinancialsFromZoho(array $zohoVc, int $localVendorId): array
    {
        $companyState = $this->taxMapper->getCompanyStateCode();
        $sourceState  = $this->resolveVendorSourceOfSupply($localVendorId, false);
        $isInter      = ($sourceState !== '' && $companyState !== '' && strtoupper($sourceState) !== strtoupper($companyState)) ? 1 : 0;

        $subTotal = (float) ($zohoVc['sub_total'] ?? 0);
        $taxTotal = (float) ($zohoVc['tax_total'] ?? 0);
        if ($subTotal <= 0 && !empty($zohoVc['line_items']) && is_array($zohoVc['line_items'])) {
            foreach ($zohoVc['line_items'] as $li) {
                $qty      = (float) ($li['quantity'] ?? 1);
                $rate     = (float) ($li['rate'] ?? 0);
                $subTotal += (float) ($li['item_total'] ?? ($qty * $rate));
                $taxTotal += (float) ($li['tax_amount'] ?? 0);
            }
            $subTotal = round($subTotal, 2);
            $taxTotal = round($taxTotal, 2);
        }

        $discAmt  = (float) ($zohoVc['discount_total'] ?? ($zohoVc['discount'] ?? 0));
        $discType = (!empty($zohoVc['discount_type']) && stripos((string) $zohoVc['discount_type'], 'percent') !== false)
            ? 'Percentage' : 'Fixed';
        $shipping = (float) ($zohoVc['shipping_charge'] ?? 0);
        $cgst     = $isInter ? 0.0 : round($taxTotal / 2, 2);
        $sgst     = $isInter ? 0.0 : round($taxTotal - $cgst, 2);
        $igst     = $isInter ? $taxTotal : 0.0;
        $total    = (float) ($zohoVc['total'] ?? 0);
        $vcAdj = $this->extractZohoAdjustment($zohoVc);
        $roundoff = isset($zohoVc['adjustment'])
            ? $vcAdj['roundoff_amount']
            : ($subTotal > 0 ? round($total - ($subTotal - $discAmt + $taxTotal + $shipping), 2) : 0.0);

        return [
            'is_inter_state'    => $isInter,
            'subtotal'          => $subTotal,
            'discount_amount'   => $discAmt,
            'discount_type'     => $discType,
            'shipping_charge'   => $shipping,
            'roundoff_amount'   => $roundoff,
            'adjustment_label'  => $vcAdj['adjustment_label'],
            'adjustment_amount' => isset($zohoVc['adjustment']) ? $vcAdj['adjustment_amount'] : 0.0,
            'cgst_amount'     => $cgst,
            'sgst_amount'     => $sgst,
            'igst_amount'     => $igst,
            'tax_amount'      => $taxTotal,
        ];
    }

    private function saveZohoLineItems(int $localId, array $lineItems): void
    {
        if (empty($lineItems)) {
            return;
        }

        $this->creditItemModel->where('vendor_credit_id', $localId)->delete();

        foreach ($lineItems as $li) {
            $zohoItemId = (string) ($li['item_id'] ?? '');
            $localProdId = null;
            if ($zohoItemId !== '') {
                $prodMap = $this->mappingModel->findByZoho('products', $zohoItemId);
                if ($prodMap) {
                    $localProdId = (int) $prodMap['local_record_id'];
                }
            }

            $qty    = (float) ($li['quantity'] ?? 1);
            $rate   = (float) ($li['rate'] ?? 0);
            $taxPct = (float) ($li['tax_percentage'] ?? 0);
            $subTot = (float) ($li['item_total'] ?? ($qty * $rate));
            $taxAmt = (float) ($li['tax_amount'] ?? round($subTot * ($taxPct / 100), 2));
            $amt    = round($subTot + $taxAmt, 2);
            if ($amt <= 0 && isset($li['bcy_total'])) {
                $amt = (float) $li['bcy_total'];
            }

            $desc = trim((string) ($li['name'] ?? ''));
            if (!empty($li['description']) && trim((string) $li['description']) !== $desc) {
                $desc = $desc !== '' ? ($desc . ' - ' . trim((string) $li['description'])) : trim((string) $li['description']);
            }

            $this->creditItemModel->insert([
                'vendor_credit_id' => $localId,
                'product_id'       => $localProdId,
                'description'      => $desc !== '' ? mb_substr($desc, 0, 255) : 'Vendor Credit Item',
                'hsn_code'         => trim((string) ($li['hsn_or_sac'] ?? '')) ?: null,
                'unit'             => trim((string) ($li['unit'] ?? '')) ?: null,
                'quantity'         => $qty > 0 ? $qty : 1,
                'rate'             => $rate,
                'tax_percentage'   => $taxPct,
                'tax_amount'       => $taxAmt,
                'amount'           => $amt,
            ]);
        }
    }

    public function normalizeLocalCredit(array $c): array
    {
        return [
            'reference_no' => trim((string) ($c['reference_no'] ?? '')),
            'amount'       => round((float) ($c['amount'] ?? 0), 2),
        ];
    }

    public function normalizeZohoCredit(array $z): array
    {
        return [
            'reference_no' => trim((string) ($z['vendor_credit_number'] ?? '')),
            'amount'       => round((float) ($z['total'] ?? 0), 2),
        ];
    }
}

