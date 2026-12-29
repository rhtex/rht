<?php

namespace App\Services\Zoho\Modules;

use App\Models\QuotationItemModel;
use App\Models\QuotationModel;
use App\Services\Zoho\ZohoHashService;
use App\Services\Zoho\ZohoSyncContext;

class EstimateSyncService extends AbstractModuleSyncService
{
    protected QuotationModel $quotationModel;
    protected QuotationItemModel $itemModel;

    public function __construct($client = null)
    {
        parent::__construct($client);
        $this->quotationModel = new QuotationModel();
        $this->itemModel      = new QuotationItemModel();
    }

    public function getModuleName(): string
    {
        return 'quotations';
    }

    public function pushToZoho(int $localId, string $operation = 'UPDATE'): array
    {
        $mapping   = $this->mappingModel->findByLocal('quotations', $localId);
        $quotation = $this->quotationModel->getQuotationById($localId);

        if ($operation === 'DELETE' || !$quotation) {
            if (!$mapping || empty($mapping['zoho_record_id'])) {
                return ['success' => true, 'message' => 'Quotation was not synced to Zoho; nothing to delete.'];
            }
            $zohoId = $mapping['zoho_record_id'];
            $delRes = $this->client->delete("/estimates/{$zohoId}", [], [
                'module'          => 'quotations',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'DELETE',
            ]);
            if (!empty($delRes['success'])) {
                $this->mappingModel->markStatus('quotations', $localId, 'DELETED_IN_ZOHO');
                return ['success' => true, 'message' => 'Estimate deleted in Zoho Books.'];
            }
            $this->mappingModel->markStatus('quotations', $localId, 'FAILED', $delRes['message'] ?? 'Delete failed');
            return $delRes;
        }

        $items           = $quotation['items'] ?? [];
        $normalizedLocal = $this->normalizeLocalQuotation($quotation, $items);

        if ($mapping && !empty($mapping['zoho_record_id']) && !empty($mapping['local_version_hash'])) {
            if (ZohoHashService::hash($normalizedLocal) === $mapping['local_version_hash'] && $mapping['sync_status'] === 'SYNCED') {
                return [
                    'success'        => true,
                    'skipped'        => true,
                    'zoho_record_id' => $mapping['zoho_record_id'],
                    'message'        => 'Quotation unchanged since last sync.',
                ];
            }
        }

        $zohoCustomerId = $this->ensureZohoCustomerId((int) $quotation['customer_id']);
        if (empty($zohoCustomerId)) {
            $msg = 'Unable to sync Customer #' . $quotation['customer_id'] . ' to Zoho Books for Quotation.';
            $this->mappingModel->markStatus('quotations', $localId, 'FAILED', $msg);
            return ['success' => false, 'message' => $msg];
        }

        $zohoId = $mapping['zoho_record_id'] ?? null;
        if (empty($zohoId) && !empty($quotation['quotation_number'])) {
            $zohoId = $this->resolveUnmappedZohoIdByNumber(
                'quotations',
                $localId,
                '/estimates',
                ['estimate_number' => $quotation['quotation_number']],
                'estimates',
                'estimate_id',
                (string) ($quotation['quotation_date'] ?? '')
            );
        }

        $payload = $this->buildZohoPayload($quotation, $items, $zohoCustomerId);
        $query   = ['ignore_auto_number_generation' => 'true'];

        $wasCreated = empty($zohoId);
        if (!empty($zohoId)) {
            $res = $this->client->put("/estimates/{$zohoId}", $payload, $query, [
                'module'          => 'quotations',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'UPDATE',
            ]);
        } else {
            $res = $this->client->post('/estimates', $payload, $query, [
                'module'          => 'quotations',
                'local_record_id' => $localId,
                'operation'       => 'CREATE',
            ]);
        }

        if (empty($res['success'])) {
            $this->mappingModel->markStatus('quotations', $localId, 'FAILED', $res['message'] ?? 'Estimate sync failed');
            return $res;
        }

        $zohoEst        = $res['data']['estimate'] ?? [];
        $newZohoId      = (string) ($zohoEst['estimate_id'] ?? $zohoId);

        // Sync lifecycle status in Zoho Books (Sent on create, Accepted on Accepted/Invoiced/Converted, Declined on Declined/Expired)
        if ($newZohoId !== '') {
            $localStatus = (string) ($quotation['status'] ?? 'Sent');
            $isConverted = !empty($quotation['converted_to_so_id']) || !empty($quotation['converted_to_invoice_id']);
            $targetZohoStatus = $this->resolveZohoStatusTarget($localStatus, $isConverted);
            $currentZohoStatus = strtolower((string) ($zohoEst['status'] ?? ($wasCreated ? 'draft' : '')));

            if ($targetZohoStatus !== null && $currentZohoStatus !== $targetZohoStatus && $currentZohoStatus !== 'invoiced') {
                $stRes = $this->applyZohoStatusTransition($newZohoId, $localId, $targetZohoStatus, $currentZohoStatus);
                if (!empty($stRes['success'])) {
                    $zohoEst['status'] = $targetZohoStatus;
                }
            }
        }

        $normalizedZoho = !empty($zohoEst) ? $this->normalizeZohoEstimate($zohoEst) : $normalizedLocal;

        $this->saveMapping(
            $localId,
            $newZohoId,
            $quotation['quotation_number'],
            $normalizedLocal,
            $normalizedZoho,
            'TO_ZOHO',
            $zohoEst['last_modified_time'] ?? null
        );

        return [
            'success'        => true,
            'zoho_record_id' => $newZohoId,
            'message'        => 'Quotation synchronized to Zoho Books Estimate.',
        ];
    }

    /**
     * Mark a Zoho Books Draft Estimate as Declined (POST /estimates/{id}/status/declined).
     * Falls back to status/sent -> status/declined if Zoho requires leaving Draft first.
     */
    public function markExpiredInZoho(int $localId): array
    {
        $mapping   = $this->mappingModel->findByLocal('quotations', $localId);
        $quotation = $this->quotationModel->getQuotationById($localId);
        if (!$quotation) {
            return ['success' => false, 'message' => 'Quotation not found.'];
        }

        $zohoId = $mapping['zoho_record_id'] ?? null;
        if (empty($zohoId) && !empty($quotation['quotation_number'])) {
            $zohoId = $this->resolveUnmappedZohoIdByNumber(
                'quotations',
                $localId,
                '/estimates',
                ['estimate_number' => $quotation['quotation_number']],
                'estimates',
                'estimate_id',
                (string) ($quotation['quotation_date'] ?? '')
            );
        }

        if (empty($zohoId)) {
            return ['success' => true, 'skipped' => true, 'message' => 'Quotation is not linked to Zoho Books.'];
        }

        // Check current Zoho status first so we only decline if it is still in Draft status in Zoho
        $detailRes = $this->client->get("/estimates/{$zohoId}", [], [
            'module'          => 'quotations',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'operation'       => 'CHECK_STATUS',
        ]);
        if (!empty($detailRes['success'])) {
            $zohoStatus = strtolower((string) ($detailRes['data']['estimate']['status'] ?? ''));
            if ($zohoStatus !== '' && $zohoStatus !== 'draft') {
                return [
                    'success'        => true,
                    'skipped'        => true,
                    'zoho_record_id' => $zohoId,
                    'message'        => "Skipped Zoho update: estimate is already '{$zohoStatus}' (not Draft).",
                ];
            }
        }

        // Mark as Declined in Zoho Books (null payload so no invalid JSON body is sent)
        $decRes = $this->client->request('POST', "/estimates/{$zohoId}/status/declined", null, [], [
            'module'          => 'quotations',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'operation'       => 'MARK_DECLINED',
        ]);

        if (empty($decRes['success'])) {
            // Fallback: some Zoho orgs require moving Draft -> Sent before Declined
            $sentRes = $this->client->request('POST', "/estimates/{$zohoId}/status/sent", null, [], [
                'module'          => 'quotations',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'MARK_SENT_BEFORE_DECLINED',
            ]);
            if (!empty($sentRes['success'])) {
                $decRes = $this->client->request('POST', "/estimates/{$zohoId}/status/declined", null, [], [
                    'module'          => 'quotations',
                    'local_record_id' => $localId,
                    'zoho_record_id'  => $zohoId,
                    'operation'       => 'MARK_DECLINED',
                ]);
            }
        }

        if (empty($decRes['success'])) {
            $this->mappingModel->markStatus('quotations', $localId, 'FAILED', $decRes['message'] ?? 'Failed to mark estimate as declined in Zoho');
            return $decRes;
        }

        $this->mappingModel->markStatus('quotations', $localId, 'SYNCED', null);
        return [
            'success'        => true,
            'zoho_record_id' => $zohoId,
            'message'        => 'Estimate marked as Declined in Zoho Books.',
        ];
    }

    /**
     * Map local quotation status / conversion state to Zoho Books status endpoint target.
     */
    protected function resolveZohoStatusTarget(string $localStatus, bool $isConverted = false): ?string
    {
        if ($isConverted || in_array($localStatus, ['Accepted', 'Invoiced'], true)) {
            return 'accepted';
        }
        if (in_array($localStatus, ['Declined', 'Expired'], true)) {
            return 'declined';
        }
        if (in_array($localStatus, ['Sent', 'Samples Sent to Customer'], true)) {
            return 'sent';
        }
        return null;
    }

    /**
     * Apply a status transition (sent / accepted / declined) on a Zoho Books Estimate,
     * automatically falling back through status/sent if Zoho rejects leaving Draft directly.
     */
    protected function applyZohoStatusTransition(string $zohoId, int $localId, string $target, string $currentZohoStatus = ''): array
    {
        $op = 'MARK_' . strtoupper($target);
        $res = $this->client->request('POST', "/estimates/{$zohoId}/status/{$target}", null, [], [
            'module'          => 'quotations',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'operation'       => $op,
        ]);

        if (empty($res['success']) && $target !== 'sent' && ($currentZohoStatus === 'draft' || $currentZohoStatus === '')) {
            $sentRes = $this->client->request('POST', "/estimates/{$zohoId}/status/sent", null, [], [
                'module'          => 'quotations',
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
                'operation'       => 'MARK_SENT_BEFORE_' . strtoupper($target),
            ]);
            if (!empty($sentRes['success'])) {
                $res = $this->client->request('POST', "/estimates/{$zohoId}/status/{$target}", null, [], [
                    'module'          => 'quotations',
                    'local_record_id' => $localId,
                    'zoho_record_id'  => $zohoId,
                    'operation'       => $op,
                ]);
            }
        }

        return $res;
    }

    /**
     * Synchronize a quotation's status to Zoho Books:
     * - Accepted / Invoiced / Converted to SO -> Accepted in Zoho
     * - Declined / Expired                    -> Declined in Zoho
     * - Sent / Samples Sent to Customer       -> Sent in Zoho
     */
    public function syncStatusInZoho(int $localId, ?string $overrideLocalStatus = null): array
    {
        $quotation = $this->quotationModel->getQuotationById($localId);
        if (!$quotation) {
            return ['success' => false, 'message' => 'Quotation not found.'];
        }

        $localStatus = $overrideLocalStatus ?? (string) ($quotation['status'] ?? '');
        $isConverted = !empty($quotation['converted_to_so_id']) || !empty($quotation['converted_to_invoice_id']);
        $target = $this->resolveZohoStatusTarget($localStatus, $isConverted);
        if ($target === null) {
            return ['success' => true, 'skipped' => true, 'message' => 'No Zoho status transition needed.'];
        }

        $mapping = $this->mappingModel->findByLocal('quotations', $localId);
        $zohoId  = $mapping['zoho_record_id'] ?? null;
        if (empty($zohoId) && !empty($quotation['quotation_number'])) {
            $zohoId = $this->resolveUnmappedZohoIdByNumber(
                'quotations',
                $localId,
                '/estimates',
                ['estimate_number' => $quotation['quotation_number']],
                'estimates',
                'estimate_id',
                (string) ($quotation['quotation_date'] ?? '')
            );
        }

        if (empty($zohoId)) {
            return ['success' => true, 'skipped' => true, 'message' => 'Quotation is not linked to Zoho Books.'];
        }

        $currentZohoStatus = '';
        $detailRes = $this->client->get("/estimates/{$zohoId}", [], [
            'module'          => 'quotations',
            'local_record_id' => $localId,
            'zoho_record_id'  => $zohoId,
            'operation'       => 'CHECK_STATUS',
        ]);
        if (!empty($detailRes['success'])) {
            $currentZohoStatus = strtolower((string) ($detailRes['data']['estimate']['status'] ?? ''));
            if ($currentZohoStatus === $target || $currentZohoStatus === 'invoiced') {
                return [
                    'success'        => true,
                    'skipped'        => true,
                    'zoho_record_id' => $zohoId,
                    'message'        => "Zoho estimate is already '{$currentZohoStatus}'.",
                ];
            }
        }

        $res = $this->applyZohoStatusTransition($zohoId, $localId, $target, $currentZohoStatus);
        if (empty($res['success'])) {
            $this->mappingModel->markStatus('quotations', $localId, 'FAILED', $res['message'] ?? "Failed to mark estimate as {$target} in Zoho");
            return $res;
        }

        $this->mappingModel->markStatus('quotations', $localId, 'SYNCED', null);
        return [
            'success'        => true,
            'zoho_record_id' => $zohoId,
            'message'        => "Estimate marked as {$target} in Zoho Books.",
        ];
    }

    /**
     * Bulk-decline all Zoho Books estimates currently in 'draft' status with date <= $cutoffDate.
     * Uses a single paginated list query (GET /estimates?status=draft) so it runs fast on shared hosting
     * and catches even unmapped estimates like D-000082.
     */
    public function declineOldDraftsInZoho(string $cutoffDate): array
    {
        $listRes = $this->client->getAllPages('/estimates', 'estimates', ['status' => 'draft'], 20, [
            'module'    => 'quotations',
            'operation' => 'LIST_DRAFT_ESTIMATES_FOR_DECLINE',
        ]);

        if (empty($listRes['success'])) {
            return [
                'success'  => false,
                'declined' => 0,
                'skipped'  => 0,
                'failed'   => 1,
                'errors'   => [$listRes['message'] ?? 'Failed to list draft estimates from Zoho Books.'],
            ];
        }

        $declined = 0;
        $skipped  = 0;
        $failed   = 0;
        $errors   = [];

        foreach (($listRes['records'] ?? []) as $est) {
            $zohoId  = (string) ($est['estimate_id'] ?? '');
            $estNo   = (string) ($est['estimate_number'] ?? $zohoId);
            $estDate = (string) ($est['date'] ?? '');

            if ($zohoId === '' || $estDate === '' || $estDate > $cutoffDate) {
                $skipped++;
                continue;
            }

            $decRes = $this->client->request('POST', "/estimates/{$zohoId}/status/declined", null, [], [
                'module'         => 'quotations',
                'zoho_record_id' => $zohoId,
                'operation'      => 'MARK_DECLINED',
            ]);

            if (empty($decRes['success'])) {
                $sentRes = $this->client->request('POST', "/estimates/{$zohoId}/status/sent", null, [], [
                    'module'         => 'quotations',
                    'zoho_record_id' => $zohoId,
                    'operation'      => 'MARK_SENT_BEFORE_DECLINED',
                ]);
                if (!empty($sentRes['success'])) {
                    $decRes = $this->client->request('POST', "/estimates/{$zohoId}/status/declined", null, [], [
                        'module'         => 'quotations',
                        'zoho_record_id' => $zohoId,
                        'operation'      => 'MARK_DECLINED',
                    ]);
                }
            }

            if (!empty($decRes['success'])) {
                $declined++;
                // Sync local quotation status to Expired if still Draft
                $localQ = $this->quotationModel->where('quotation_number', $estNo)->first();
                if ($localQ && ($localQ['status'] ?? '') === 'Draft') {
                    $this->quotationModel->update((int) $localQ['id'], ['status' => 'Expired']);
                }
            } else {
                $failed++;
                $errors[] = "{$estNo}: " . ($decRes['message'] ?? 'Failed to decline in Zoho');
            }
        }

        return [
            'success'  => $failed === 0,
            'declined' => $declined,
            'skipped'  => $skipped,
            'failed'   => $failed,
            'errors'   => $errors,
        ];
    }

    /**
     * Bulk-sync all local Accepted / Invoiced / Converted-to-SO / Declined quotation statuses
     * to Zoho Books for any Zoho estimates currently still in 'sent' or 'draft' status.
     */
    public function syncAllQuotationStatusesToZoho(): array
    {
        $localQuotes = $this->quotationModel
            ->select('id, quotation_number, status, converted_to_so_id, converted_to_invoice_id')
            ->groupStart()
                ->whereIn('status', ['Accepted', 'Declined', 'Invoiced'])
                ->orWhere('converted_to_so_id IS NOT NULL', null, false)
                ->orWhere('converted_to_invoice_id IS NOT NULL', null, false)
            ->groupEnd()
            ->findAll();

        if (empty($localQuotes)) {
            return [
                'success'  => true,
                'accepted' => 0,
                'declined' => 0,
                'skipped'  => 0,
                'failed'   => 0,
                'errors'   => [],
                'message'  => 'No Accepted, Declined, or Converted quotations found locally.',
            ];
        }

        // Index local target status by quotation_number and by mapped zoho_record_id
        $targetByNumber = [];
        $targetByZohoId = [];
        $mappings = $this->mappingModel
            ->where('module', 'quotations')
            ->where('zoho_record_id IS NOT NULL', null, false)
            ->findAll();
        $zohoIdByLocalId = [];
        foreach ($mappings as $m) {
            if (!empty($m['local_record_id']) && !empty($m['zoho_record_id'])) {
                $zohoIdByLocalId[(int) $m['local_record_id']] = (string) $m['zoho_record_id'];
            }
        }

        foreach ($localQuotes as $q) {
            $qId = (int) $q['id'];
            $isConverted = !empty($q['converted_to_so_id']) || !empty($q['converted_to_invoice_id']);
            $target = $this->resolveZohoStatusTarget((string) ($q['status'] ?? ''), $isConverted);
            if ($target !== 'accepted' && $target !== 'declined') {
                continue;
            }
            $entry = ['local_id' => $qId, 'number' => (string) ($q['quotation_number'] ?? ''), 'target' => $target];
            if ($entry['number'] !== '') {
                $targetByNumber[strtoupper(trim($entry['number']))] = $entry;
            }
            if (isset($zohoIdByLocalId[$qId])) {
                $targetByZohoId[$zohoIdByLocalId[$qId]] = $entry;
            }
        }

        // Fetch Zoho estimates that are still 'sent' or 'draft'
        $zohoCandidates = [];
        foreach (['sent', 'draft'] as $zStatus) {
            $listRes = $this->client->getAllPages('/estimates', 'estimates', ['status' => $zStatus], 20, [
                'module'    => 'quotations',
                'operation' => 'LIST_' . strtoupper($zStatus) . '_ESTIMATES_STATUS_SYNC',
            ]);
            if (empty($listRes['success'])) {
                return [
                    'success'  => false,
                    'accepted' => 0,
                    'declined' => 0,
                    'skipped'  => 0,
                    'failed'   => 1,
                    'errors'   => [$listRes['message'] ?? "Failed to list {$zStatus} estimates from Zoho."],
                    'message'  => $listRes['message'] ?? "Failed to list {$zStatus} estimates from Zoho.",
                ];
            }
            foreach (($listRes['records'] ?? []) as $est) {
                $est['_fetched_status'] = $zStatus;
                $zohoCandidates[(string) ($est['estimate_id'] ?? '')] = $est;
            }
        }

        $accepted = 0;
        $declined = 0;
        $skipped  = 0;
        $failed   = 0;
        $errors   = [];

        foreach ($zohoCandidates as $zohoId => $est) {
            if ($zohoId === '') {
                continue;
            }
            $estNoKey = strtoupper(trim((string) ($est['estimate_number'] ?? '')));
            $match = $targetByZohoId[$zohoId] ?? ($estNoKey !== '' ? ($targetByNumber[$estNoKey] ?? null) : null);
            if (!$match) {
                $skipped++;
                continue;
            }

            $target  = $match['target'];
            $localId = $match['local_id'];
            $curSt   = (string) ($est['_fetched_status'] ?? '');

            $res = $this->applyZohoStatusTransition($zohoId, $localId, $target, $curSt);
            if (!empty($res['success'])) {
                if ($target === 'accepted') {
                    $accepted++;
                } else {
                    $declined++;
                }
                $this->mappingModel->markStatus('quotations', $localId, 'SYNCED', null);
            } else {
                $failed++;
                $errors[] = ($match['number'] ?: $zohoId) . ' (' . $target . '): ' . ($res['message'] ?? 'Failed');
                $this->mappingModel->markStatus('quotations', $localId, 'FAILED', $res['message'] ?? 'Status sync failed');
            }
        }

        $msg = "Zoho Quotation Status Sync complete — Accepted: {$accepted}, Declined: {$declined}, Failed: {$failed}.";
        if (!empty($errors)) {
            $msg .= ' Errors: ' . implode(' | ', array_slice($errors, 0, 3));
        }

        return [
            'success'  => $failed === 0,
            'accepted' => $accepted,
            'declined' => $declined,
            'skipped'  => $skipped,
            'failed'   => $failed,
            'errors'   => $errors,
            'message'  => $msg,
        ];
    }

    public function pullFromZoho(bool $incremental = false, bool $checkConflicts = true): array
    {
        $query = [];
        if ($incremental) {
            $cursor = $this->cursorModel->getCursor('quotations');
            if (!empty($cursor['last_zoho_modified_time'])) {
                $query['last_modified_time'] = $cursor['last_zoho_modified_time'];
            }
        }

        $listRes = $this->client->getAllPages('/estimates', 'estimates', $query, 50, [
            'module'    => 'quotations',
            'direction' => 'FROM_ZOHO',
            'operation' => 'LIST_ESTIMATES',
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

        foreach ($listRes['records'] as $summary) {
            $stats['total_processed']++;
            $zohoId = (string) ($summary['estimate_id'] ?? '');
            if ($zohoId === '') {
                continue;
            }

            $mapping = $this->mappingModel->findByZoho('quotations', $zohoId);
            if ($mapping && !empty($summary['last_modified_time']) && $mapping['zoho_last_modified_time'] === $summary['last_modified_time'] && $mapping['sync_status'] === 'SYNCED') {
                $stats['skipped_count']++;
                continue;
            }

            $detailRes = $this->client->get("/estimates/{$zohoId}", [], [
                'module'         => 'quotations',
                'zoho_record_id' => $zohoId,
                'direction'      => 'FROM_ZOHO',
                'operation'      => 'GET_ESTIMATE_DETAIL',
            ]);

            $zohoEst  = !empty($detailRes['success']) ? ($detailRes['data']['estimate'] ?? $summary) : $summary;
            $applyRes = $this->applyZohoRecordToLocal($zohoEst, !$checkConflicts);
            $act      = $applyRes['action'] ?? 'SKIPPED';
            if ($act === 'CREATED') {
                $stats['created_count']++;
            } elseif ($act === 'UPDATED') {
                $stats['updated_count']++;
            } elseif ($act === 'CONFLICT') {
                $stats['conflict_count']++;
            } elseif ($act === 'FAILED') {
                $stats['failed_count']++;
            } else {
                $stats['skipped_count']++;
            }

            if (!empty($zohoEst['last_modified_time'])) {
                $latestModified = $zohoEst['last_modified_time'];
            }
        }

        $this->cursorModel->updateCursor('quotations', [
            'last_zoho_modified_time' => $latestModified ?: date('Y-m-d\TH:i:sO'),
            'last_full_sync_at'       => date('Y-m-d H:i:s'),
        ]);

        return array_merge(['success' => true], $stats);
    }

    public function applyZohoRecordToLocal(array $zohoEst, bool $forceOverwrite = false): array
    {
        $zohoId = (string) ($zohoEst['estimate_id'] ?? '');
        if ($zohoId === '') {
            return ['success' => false, 'action' => 'FAILED', 'message' => 'Missing Zoho estimate_id'];
        }

        $mapping   = $this->mappingModel->findByZoho('quotations', $zohoId);
        $localQuot = null;

        if ($mapping) {
            $localQuot = $this->quotationModel->getQuotationById((int) $mapping['local_record_id']);
        }
        if (!$localQuot && !empty($zohoEst['estimate_number'])) {
            $found = $this->quotationModel->where('quotation_number', trim($zohoEst['estimate_number']))->first();
            if ($found) {
                $localQuot = $this->quotationModel->getQuotationById((int) $found['id']);
            }
        }

        $normalizedZoho = $this->normalizeZohoEstimate($zohoEst);

        if ($localQuot && !$forceOverwrite && $mapping) {
            $localId         = (int) $localQuot['id'];
            $normalizedLocal = $this->normalizeLocalQuotation($localQuot, $localQuot['items'] ?? []);

            $eval = $this->conflictService->evaluate(
                'quotations',
                $localId,
                $zohoId,
                $localQuot['quotation_number'] ?? $zohoId,
                $normalizedLocal,
                $normalizedZoho,
                $localQuot['updated_at'] ?? null,
                $zohoEst['last_modified_time'] ?? null,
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

        $localCustomerId = $this->ensureLocalCustomerId((string) ($zohoEst['customer_id'] ?? ''), $zohoEst['customer_name'] ?? null);
        if (!$localCustomerId) {
            return ['success' => false, 'action' => 'FAILED', 'message' => 'Could not resolve local customer for Zoho Estimate ' . $zohoId];
        }

        return ZohoSyncContext::runAsZoho(function () use ($zohoEst, $zohoId, $localQuot, $localCustomerId, $normalizedZoho) {
            $companyState = $this->taxMapper->getCompanyStateCode();
            $placeOfSupply = strtoupper(trim((string) ($zohoEst['place_of_supply'] ?? $companyState)));
            $isInterState  = ($placeOfSupply !== '' && $placeOfSupply !== $companyState) ? 1 : 0;

            $statusMap = [
                'draft'    => 'Draft',
                'sent'     => 'Sent',
                'accepted' => 'Accepted',
                'declined' => 'Declined',
                'invoiced' => 'Invoiced',
                'expired'  => 'Expired',
            ];
            $zohoStatus = strtolower((string) ($zohoEst['status'] ?? 'draft'));

            $quotData = [
                'customer_id'      => $localCustomerId,
                'quotation_number' => trim((string) ($zohoEst['estimate_number'] ?? ($localQuot['quotation_number'] ?? $this->quotationModel->generateQuotationNumber()))),
                'quotation_date'   => $zohoEst['date'] ?? date('Y-m-d'),
                'expiry_date'      => $zohoEst['expiry_date'] ?? null,
                'reference_number' => $zohoEst['reference_number'] ?? null,
                'status'           => $statusMap[$zohoStatus] ?? 'Draft',
                'is_inter_state'   => $isInterState,
                'subtotal'         => (float) ($zohoEst['sub_total'] ?? 0),
                'discount_amount'  => (float) ($zohoEst['discount_total'] ?? $zohoEst['discount'] ?? 0),
                'discount_type'    => 'Fixed',
                'shipping_charge'  => (float) ($zohoEst['shipping_charge'] ?? 0),
                'tax_amount'        => (float) ($zohoEst['tax_total'] ?? 0),
                'roundoff_amount'   => ($estAdj = $this->extractZohoAdjustment($zohoEst))['roundoff_amount'],
                'adjustment_label'  => $estAdj['adjustment_label'],
                'adjustment_amount' => $estAdj['adjustment_amount'],
                'total_amount'      => (float) ($zohoEst['total'] ?? 0),
                'notes'            => $zohoEst['notes'] ?? null,
                'terms'            => $zohoEst['terms'] ?? null,
            ];

            if ($localQuot) {
                $localId = (int) $localQuot['id'];
                $this->quotationModel->skipValidation(true)->update($localId, $quotData);
                $this->itemModel->where('quotation_id', $localId)->delete();
                $action = 'UPDATED';
            } else {
                $localId = (int) $this->quotationModel->skipValidation(true)->insert($quotData, true);
                $action = 'CREATED';
            }

            foreach (($zohoEst['line_items'] ?? []) as $li) {
                $prodId   = $this->ensureLocalProductId($li['item_id'] ?? null, $li['name'] ?? null, $li['sku'] ?? null, (float) ($li['rate'] ?? 0), $li['hsn_or_sac'] ?? null);
                $taxRates = $this->taxMapper->extractLineTaxRates($li, (bool) $isInterState);
                $qty      = (float) ($li['quantity'] ?? 1);
                $rate     = (float) ($li['rate'] ?? 0);

                $this->itemModel->insert([
                    'quotation_id'   => $localId,
                    'product_id'     => $prodId,
                    'description'    => $li['description'] ?? ($li['name'] ?? ''),
                    'hsn_code'       => $li['hsn_or_sac'] ?? null,
                    'quantity'       => $qty,
                    'rate'           => $rate,
                    'tax_percentage' => $taxRates['tax_percentage'],
                    'amount'         => (float) ($li['item_total'] ?? ($qty * $rate)),
                ]);
            }

            $updated         = $this->quotationModel->getQuotationById($localId);
            $normalizedLocal = $this->normalizeLocalQuotation($updated, $updated['items'] ?? []);

            $this->saveMapping(
                $localId,
                $zohoId,
                $updated['quotation_number'],
                $normalizedLocal,
                $normalizedZoho,
                'FROM_ZOHO',
                $zohoEst['last_modified_time'] ?? null
            );

            return [
                'success'         => true,
                'action'          => $action,
                'local_record_id' => $localId,
                'zoho_record_id'  => $zohoId,
            ];
        });
    }

    protected function buildZohoPayload(array $quotation, array $items, string $zohoCustomerId): array
    {
        $isInterState  = !empty($quotation['is_inter_state']);
        $placeOfSupply = $this->resolveCustomerPlaceOfSupply((int) $quotation['customer_id'], $isInterState);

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
                $li['name'] = (string) ($item['description'] ?: 'Item');
            }
            if (!empty($item['hsn_code'])) {
                $li['hsn_or_sac'] = trim((string) $item['hsn_code']);
            }
            if ($zohoTaxId) {
                $li['tax_id'] = $zohoTaxId;
            }
            $lineItems[] = $li;
        }

        $discountVal = (float) ($quotation['discount_amount'] ?? 0);
        $discountStr = ($quotation['discount_type'] ?? 'Fixed') === 'Percentage'
            ? $discountVal . '%'
            : round($discountVal, 2);

        $payload = [
            'customer_id'             => $zohoCustomerId,
            'estimate_number'         => $quotation['quotation_number'],
            'date'                    => $quotation['quotation_date'],
            'place_of_supply'         => $placeOfSupply,
            'reference_number'        => (string) ($quotation['reference_number'] ?? ''),
            'line_items'              => $lineItems,
            'discount'                => $discountStr,
            'is_discount_before_tax'  => true,
            'discount_type'           => 'entity_level',
            'shipping_charge'         => round((float) ($quotation['shipping_charge'] ?? 0), 2),
            'adjustment'              => ($estPushAdj = $this->buildZohoAdjustment($quotation))['adjustment'],
            'adjustment_description'  => $estPushAdj['adjustment_description'],
            'notes'                   => (string) ($quotation['notes'] ?? ''),
            'terms'                   => (string) ($quotation['terms'] ?? ''),
        ];

        if (!empty($quotation['expiry_date'])) {
            $payload['expiry_date'] = $quotation['expiry_date'];
        }

        return $payload;
    }

    public function normalizeLocalQuotation(array $q, array $items): array
    {
        return [
            'quotation_number' => trim((string) ($q['quotation_number'] ?? '')),
            'date'             => (string) ($q['quotation_date'] ?? ''),
            'subtotal'         => round((float) ($q['subtotal'] ?? 0), 2),
            'discount_amount'  => round((float) ($q['discount_amount'] ?? 0), 2),
            'tax_amount'       => round((float) ($q['tax_amount'] ?? 0), 2),
            'total_amount'     => round((float) ($q['total_amount'] ?? 0), 2),
            'items_count'      => count($items),
        ];
    }

    public function normalizeZohoEstimate(array $z): array
    {
        return [
            'quotation_number' => trim((string) ($z['estimate_number'] ?? '')),
            'date'             => (string) ($z['date'] ?? ''),
            'subtotal'         => round((float) ($z['sub_total'] ?? 0), 2),
            'discount_amount'  => round((float) ($z['discount_total'] ?? $z['discount'] ?? 0), 2),
            'tax_amount'       => round((float) ($z['tax_total'] ?? 0), 2),
            'total_amount'     => round((float) ($z['total'] ?? 0), 2),
            'items_count'      => isset($z['line_items']) && is_array($z['line_items']) ? count($z['line_items']) : 0,
        ];
    }
}

