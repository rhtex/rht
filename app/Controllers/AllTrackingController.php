<?php

namespace App\Controllers;

use App\Models\CustomTrackingModel;

class AllTrackingController extends BaseController
{
    protected CustomTrackingModel $customModel;

    public function __construct()
    {
        CustomTrackingModel::ensureTableExists();
        $this->customModel = new CustomTrackingModel();
    }

    public function index()
    {
        $activeTab = (string) ($this->request->getGet('tab') ?: 'all');
        $validTabs = ['all', 'parcel', 'doc', 'return_shipment', 'custom'];
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'all';
        }

        $filters = [
            'tab'       => $activeTab,
            'search'    => trim((string) $this->request->getGet('search')),
            'status'    => trim((string) $this->request->getGet('status')),
            'from_date' => trim((string) $this->request->getGet('from_date')),
            'to_date'   => trim((string) $this->request->getGet('to_date')),
        ];

        $allByType = [
            'parcel'          => $this->fetchParcelTrackings($filters),
            'doc'             => $this->fetchDocTrackings($filters),
            'return_shipment' => $this->fetchReturnShipments($filters),
            'custom'          => $this->fetchCustomTrackings($filters),
        ];

        $tabCounts = [
            'all'             => count($allByType['parcel']) + count($allByType['doc']) + count($allByType['return_shipment']) + count($allByType['custom']),
            'parcel'          => count($allByType['parcel']),
            'doc'             => count($allByType['doc']),
            'return_shipment' => count($allByType['return_shipment']),
            'custom'          => count($allByType['custom']),
        ];

        if ($activeTab === 'all') {
            $rows = array_merge(
                $allByType['parcel'],
                $allByType['doc'],
                $allByType['return_shipment'],
                $allByType['custom']
            );
            usort($rows, static function ($a, $b) {
                return strcmp((string) ($b['dispatch_date'] ?? $b['created_at'] ?? ''), (string) ($a['dispatch_date'] ?? $a['created_at'] ?? ''));
            });
        } else {
            $rows = $allByType[$activeTab];
        }

        $stats = [
            'total'      => count($rows),
            'delivered'  => 0,
            'in_transit' => 0,
            'pending'    => 0,
        ];

        foreach ($rows as $r) {
            $s = strtolower(trim((string) ($r['status'] ?? 'pending')));
            if ($s === 'delivered' || str_contains($s, 'receiv')) {
                $stats['delivered']++;
            } elseif (str_contains($s, 'out for delivery') || str_contains($s, 'transit') || str_contains($s, 'dispatch') || str_contains($s, 'book') || str_contains($s, 'ship')) {
                $stats['in_transit']++;
            } else {
                $stats['pending']++;
            }
        }

        return view('all_tracking/index', [
            'title'      => 'All Tracking',
            'activeTab'  => $activeTab,
            'tabCounts'  => $tabCounts,
            'rows'       => $rows,
            'stats'      => $stats,
            'filters'    => $filters,
            'transports' => $this->getTransportsList(),
        ]);
    }

    protected function applySearchAndStatusFilter(array $rows, array $filters): array
    {
        $search = strtolower($filters['search'] ?? '');
        $status = strtolower($filters['status'] ?? '');
        $from   = $filters['from_date'] ?? '';
        $to     = $filters['to_date'] ?? '';

        return array_values(array_filter($rows, static function ($r) use ($search, $status, $from, $to) {
            $rowStatus = strtolower(trim((string) ($r['status'] ?? '')));
            if ($status === '') {
                // Hide Delivered / Received by default (keep "Out for Delivery" visible as active/in-transit)
                if ($rowStatus === 'delivered' || str_contains($rowStatus, 'receiv')) {
                    return false;
                }
            } elseif ($status !== 'all' && $rowStatus !== $status) {
                return false;
            }
            $d = substr((string) ($r['dispatch_date'] ?? ''), 0, 10);
            if ($from !== '' && ($d === '' || $d < $from)) {
                return false;
            }
            if ($to !== '' && ($d === '' || $d > $to)) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $r['doc_number'] ?? '',
                    $r['sub_ref'] ?? '',
                    $r['party_name'] ?? '',
                    $r['courier_transport'] ?? '',
                    $r['tracking_number'] ?? '',
                    $r['notes'] ?? '',
                ]));
                if (!str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        }));
    }

    protected function fetchParcelTrackings(array $filters): array
    {
        $db = db_connect();
        $hasCarrierCols = $db->fieldExists('carrier_live_status', 'invoices');
        $selectCols = 'i.id, i.invoice_number, i.invoice_date, i.transport_name, i.waybill_number, i.waybill_date, i.delivery_status, i.delivered_date, i.created_at, c.name as customer_name';
        if ($hasCarrierCols) {
            $selectCols .= ', i.carrier_live_status, i.carrier_transit_details, i.carrier_last_synced_at';
        }
        $rows = $db->table('invoices i')
            ->select($selectCols)
            ->join('customers c', 'c.id = i.customer_id', 'left')
            ->groupStart()
                ->where('i.waybill_number IS NOT NULL', null, false)
                ->where('i.waybill_number !=', '')
                ->orWhere('i.transport_name IS NOT NULL', null, false)
                ->where('i.transport_name !=', '')
            ->groupEnd()
            ->orderBy('i.id', 'DESC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $trDet = !empty($r['carrier_transit_details']) ? (json_decode((string) $r['carrier_transit_details'], true) ?: []) : [];
            $out[] = [
                'source'                  => 'parcel',
                'source_label'            => 'Parcel Tracking',
                'id'                      => (int) $r['id'],
                'doc_number'              => $r['invoice_number'],
                'sub_ref'                 => 'Invoice Parcel',
                'party_name'              => $r['customer_name'] ?: '-',
                'courier_transport'       => $r['transport_name'] ?: '-',
                'tracking_number'         => $r['waybill_number'] ?: '',
                'dispatch_date'           => $r['waybill_date'] ?: $r['invoice_date'],
                'carrier_live_status'     => $r['carrier_live_status'] ?? '',
                'carrier_delivery_branch' => $trDet['delivery_branch'] ?? '',
                'carrier_transit_details' => $trDet ?: null,
                'carrier_last_synced_at'  => $r['carrier_last_synced_at'] ?? '',
                'delivered_date'    => $r['delivered_date'] ?? null,
                'status'            => $r['delivery_status'] ?: 'Pending',
                'notes'             => '',
                'created_at'        => $r['created_at'],
                'view_url'          => site_url('invoices/view/' . $r['id']),
                'module_url'        => site_url('invoices/tracking'),
            ];
        }

        // Also include Quotations marked as "Samples Sent to Customer"
        \App\Models\QuotationModel::ensureTrackingColumns();
        if ($db->tableExists('quotations')) {
            $qRows = $db->table('quotations q')
                ->select('q.id, q.quotation_number, q.quotation_date, q.transport_name, q.waybill_number, q.waybill_date, q.delivery_status, q.delivered_date, q.created_at, c.name as customer_name')
                ->join('customers c', 'c.id = q.customer_id', 'left')
                ->where('q.status', 'Samples Sent to Customer')
                ->groupStart()
                    ->where('q.transport_name !=', 'HAND in Person')
                    ->orWhere('q.transport_name IS NULL', null, false)
                ->groupEnd()
                ->orderBy('q.id', 'DESC')
                ->limit(150)
                ->get()
                ->getResultArray();

            foreach ($qRows as $qr) {
                $out[] = [
                    'source'            => 'quotation_parcel',
                    'source_label'      => 'Quotation Parcel',
                    'id'                => (int) $qr['id'],
                    'doc_number'        => $qr['quotation_number'],
                    'sub_ref'           => 'Quotation Parcel',
                    'party_name'        => $qr['customer_name'] ?: '-',
                    'courier_transport' => $qr['transport_name'] ?: '-',
                    'tracking_number'   => $qr['waybill_number'] ?: '',
                    'dispatch_date'     => $qr['waybill_date'] ?: $qr['quotation_date'],
                    'delivered_date'    => $qr['delivered_date'] ?? null,
                    'status'            => $qr['delivery_status'] ?: 'Pending',
                    'notes'             => '',
                    'created_at'        => $qr['created_at'],
                    'view_url'          => site_url('quotations/view/' . $qr['id'] . '?mode=single'),
                    'module_url'        => site_url('invoices/tracking'),
                ];
            }
        }

        usort($out, static function ($a, $b) {
            return strcmp((string) ($b['dispatch_date'] ?? $b['created_at'] ?? ''), (string) ($a['dispatch_date'] ?? $a['created_at'] ?? ''));
        });

        return $this->applySearchAndStatusFilter($out, $filters);
    }

    protected function fetchDocTrackings(array $filters): array
    {
        $db = db_connect();
        $hasDocLive = $db->fieldExists('doc_live_status', 'invoices');
        $hasDocSync = $db->fieldExists('doc_last_synced_at', 'invoices');
        $docCols = 'i.id, i.invoice_number, i.invoice_date, i.doc_courier_name, i.doc_tracking_number, i.doc_dispatched_date, i.doc_status, i.doc_received_date, i.created_at, c.name as customer_name';
        if ($hasDocLive) {
            $docCols .= ', i.doc_live_status, i.doc_transit_details';
        }
        if ($hasDocSync) {
            $docCols .= ', i.doc_last_synced_at';
        }
        $rows = $db->table('invoices i')
            ->select($docCols)
            ->join('customers c', 'c.id = i.customer_id', 'left')
            ->groupStart()
                ->where('i.doc_tracking_number IS NOT NULL', null, false)
                ->where('i.doc_tracking_number !=', '')
                ->orWhere('i.doc_courier_name IS NOT NULL', null, false)
                ->where('i.doc_courier_name !=', '')
            ->groupEnd()
            ->orderBy('i.id', 'DESC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $docDet = !empty($r['doc_transit_details']) ? (json_decode((string) $r['doc_transit_details'], true) ?: []) : [];
            $out[] = [
                'source'                  => 'doc',
                'source_label'            => 'Invoice Doc Tracking',
                'id'                      => (int) $r['id'],
                'doc_number'              => $r['invoice_number'],
                'sub_ref'                 => 'Document Courier',
                'party_name'              => $r['customer_name'] ?: '-',
                'courier_transport'       => $r['doc_courier_name'] ?: '-',
                'tracking_number'         => $r['doc_tracking_number'] ?: '',
                'dispatch_date'           => $r['doc_dispatched_date'] ?: $r['invoice_date'],
                'delivered_date'          => $r['doc_received_date'] ?? null,
                'status'                  => $r['doc_status'] ?: 'Pending',
                'carrier_live_status'     => $r['doc_live_status'] ?? '',
                'carrier_delivery_branch' => $docDet['delivery_branch'] ?? ($docDet['to'] ?? ''),
                'carrier_transit_details' => $docDet ?: null,
                'carrier_last_synced_at'  => !empty($r['doc_last_synced_at']) ? $r['doc_last_synced_at'] : ($docDet['synced_at'] ?? ''),
                'notes'                   => '',
                'created_at'              => $r['created_at'],
                'view_url'                => site_url('invoices/view/' . $r['id']),
                'module_url'              => site_url('invoices/doc-tracking'),
            ];
        }

        return $this->applySearchAndStatusFilter($out, $filters);
    }

    protected function fetchReturnShipments(array $filters): array
    {
        $db = db_connect();
        if (!$db->tableExists('return_shipments')) {
            return [];
        }

        $rows = $db->table('return_shipments rs')
            ->select('rs.*, v.name as vendor_name')
            ->join('vendors v', 'v.id = rs.vendor_id', 'left')
            ->orderBy('rs.id', 'DESC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'source'            => 'return_shipment',
                'source_label'      => 'Return Shipment',
                'id'                => (int) $r['id'],
                'doc_number'        => $r['reference_no'] ?: ('RS-' . $r['id']),
                'sub_ref'           => trim(($r['packages_count'] ? $r['packages_count'] . ' Pkgs' : '') . ($r['bales_count'] ? ' / ' . $r['bales_count'] . ' Bales' : '')),
                'party_name'        => $r['vendor_name'] ?: '-',
                'courier_transport' => $r['transport_name'] ?: '-',
                'tracking_number'   => $r['waybill_number'] ?: '',
                'dispatch_date'     => $r['waybill_date'] ?: $r['return_date'],
                'delivered_date'    => null,
                'status'            => $r['delivery_status'] ?: ($r['status'] ?: 'Pending'),
                'notes'             => $r['notes'] ?? '',
                'created_at'        => $r['created_at'],
                'view_url'          => site_url('vendors/returns/shipments'),
                'module_url'        => site_url('vendors/returns/shipments'),
            ];
        }

        return $this->applySearchAndStatusFilter($out, $filters);
    }

    protected function fetchCustomTrackings(array $filters): array
    {
        $rows = $this->customModel->orderBy('id', 'DESC')->findAll(250);
        $out  = [];

        foreach ($rows as $r) {
            $out[] = [
                'source'            => 'custom',
                'source_label'      => 'Custom Tracking',
                'id'                => (int) $r['id'],
                'doc_number'        => $r['tracking_title'],
                'sub_ref'           => $r['reference_no'] ?: '',
                'party_name'        => $r['party_name'] ?: '-',
                'party_phone'       => $r['party_phone'] ?: '',
                'courier_transport' => $r['courier_transport'] ?: '-',
                'tracking_number'   => $r['tracking_number'] ?: '',
                'dispatch_date'     => $r['dispatch_date'],
                'expected_date'     => $r['expected_date'],
                'delivered_date'    => $r['delivered_date'],
                'status'            => $r['status'] ?: 'Pending',
                'notes'             => $r['notes'] ?? '',
                'created_at'        => $r['created_at'],
                'view_url'          => '',
                'module_url'        => site_url('all_tracking?tab=custom'),
                'raw'               => $r,
            ];
        }

        return $this->applySearchAndStatusFilter($out, $filters);
    }

    protected function getTransportsList(): array
    {
        $db = db_connect();
        if (!$db->tableExists('transports')) {
            return [];
        }

        return $db->table('transports')
            ->select('id, transport_name, transport_type, branch')
            ->orderBy('transport_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function createCustom()
    {
        return view('all_tracking/form', [
            'title'      => 'New Custom Tracking',
            'tracking'   => null,
            'transports' => $this->getTransportsList(),
        ]);
    }

    public function viewCustom(int $id)
    {
        $row = $this->customModel->find($id);
        if (!$row) {
            return redirect()->to('all_tracking?tab=custom')->with('error', 'Custom tracking record not found.');
        }

        $trackUrl = \App\Models\TransportModel::resolveTrackingUrl($row['courier_transport'] ?? '', $row['tracking_number'] ?? '');

        return view('all_tracking/view', [
            'title'      => 'View Custom Tracking',
            'tracking'   => $row,
            'track_url'  => $trackUrl,
            'transports' => $this->getTransportsList(),
        ]);
    }

    public function editCustom(int $id)
    {
        $row = $this->customModel->find($id);
        if (!$row) {
            return redirect()->to('all_tracking?tab=custom')->with('error', 'Custom tracking record not found.');
        }

        return view('all_tracking/form', [
            'title'      => 'Edit Custom Tracking',
            'tracking'   => $row,
            'transports' => $this->getTransportsList(),
        ]);
    }

    protected function handleCustomWaybillUpload(?array $existingRow): array
    {
        $wbImg = $this->request->getFile('waybill_image');
        if (!$wbImg || $wbImg->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'filename' => null];
        }
        if (!$this->validate(['waybill_image' => 'max_size[waybill_image,5120]|is_image[waybill_image]'])) {
            return ['ok' => false, 'error' => 'Waybill image must be a valid image file (max 5MB).'];
        }
        if ($wbImg->isValid() && !$wbImg->hasMoved()) {
            $uploadDir = ROOTPATH . 'public/uploads/custom_trackings';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newName = $wbImg->getRandomName();
            $wbImg->move($uploadDir, $newName);
            \App\Libraries\ImageCompressor::compress($uploadDir . '/' . $newName);
            if (!empty($existingRow['waybill_image']) && is_file($uploadDir . '/' . $existingRow['waybill_image'])) {
                @unlink($uploadDir . '/' . $existingRow['waybill_image']);
            }
            return ['ok' => true, 'filename' => $newName];
        }
        return ['ok' => true, 'filename' => null];
    }

    public function saveCustom()
    {
        $post  = $this->request->getPost();
        $id    = (int) ($post['id'] ?? 0);
        $title = trim((string) ($post['tracking_title'] ?? ''));

        if ($title === '') {
            return redirect()->back()->withInput()->with('error', 'Tracking title is required.');
        }

        $existing = null;
        if ($id > 0) {
            $existing = $this->customModel->find($id);
            if (!$existing) {
                return redirect()->to('all_tracking?tab=custom')->with('error', 'Custom tracking record not found.');
            }
        }

        $status       = trim((string) ($post['status'] ?? 'Pending'));
        $trackingNo   = trim((string) ($post['tracking_number'] ?? ''));
        $dispatchDate = trim((string) ($post['dispatch_date'] ?? ''));

        if ($existing && ($existing['status'] ?? 'Pending') !== 'Pending' && $status === 'Pending') {
            return redirect()->back()->withInput()->with('error', 'Dispatched tracking cannot be reverted to Pending.');
        }

        if ($status !== 'Pending' && $status !== 'Cancelled' && ($trackingNo === '' || $dispatchDate === '')) {
            return redirect()->back()->withInput()->with('error', 'Waybill / Tracking # and Dispatch Date are required for status ' . $status . '.');
        }

        $uploadRes = $this->handleCustomWaybillUpload($existing);
        if (!$uploadRes['ok']) {
            return redirect()->back()->withInput()->with('error', $uploadRes['error']);
        }

        $data = [
            'tracking_title'    => $title,
            'reference_no'      => trim((string) ($post['reference_no'] ?? '')) ?: null,
            'party_name'        => trim((string) ($post['party_name'] ?? '')) ?: null,
            'party_phone'       => trim((string) ($post['party_phone'] ?? '')) ?: null,
            'party_address'     => trim((string) ($post['party_address'] ?? '')) ?: null,
            'transport_type'    => trim((string) ($post['transport_type'] ?? '')) ?: null,
            'courier_transport' => trim((string) ($post['courier_transport'] ?? '')) ?: null,
            'tracking_number'   => $trackingNo ?: null,
            'dispatch_date'     => $dispatchDate !== '' ? $dispatchDate : null,
            'expected_date'     => !empty($post['expected_date']) ? $post['expected_date'] : null,
            'delivered_date'    => !empty($post['delivered_date']) ? $post['delivered_date'] : null,
            'status'            => $status,
            'notes'             => trim((string) ($post['notes'] ?? '')) ?: null,
        ];

        if ($uploadRes['filename'] !== null) {
            $data['waybill_image'] = $uploadRes['filename'];
        }

        if ($id > 0) {
            $this->customModel->update($id, $data);
            return redirect()->to('all_tracking/view-custom/' . $id)->with('success', 'Custom tracking updated successfully.');
        }

        $data['created_by'] = session('user_id') ?? null;
        $this->customModel->insert($data);
        return redirect()->to('all_tracking?tab=custom')->with('success', 'Custom tracking created successfully.');
    }

    public function deleteCustom(int $id)
    {
        $row = $this->customModel->find($id);
        if (!$row) {
            return redirect()->to('all_tracking?tab=custom')->with('error', 'Custom tracking record not found.');
        }

        if (!empty($row['waybill_image'])) {
            $imgPath = ROOTPATH . 'public/uploads/custom_trackings/' . $row['waybill_image'];
            if (is_file($imgPath)) {
                @unlink($imgPath);
            }
        }

        $this->customModel->delete($id);
        return redirect()->to('all_tracking?tab=custom')->with('success', 'Custom tracking deleted.');
    }

    public function updateCustomStatus(int $id)
    {
        $row = $this->customModel->find($id);
        if (!$row) {
            return redirect()->to('all_tracking?tab=custom')->with('error', 'Custom tracking record not found.');
        }

        $curStatus     = (string) ($row['status'] ?? 'Pending');
        $status        = trim((string) ($this->request->getPost('status') ?? 'Pending'));
        $deliveredDate = trim((string) ($this->request->getPost('delivered_date') ?? ''));
        $notes         = $this->request->getPost('notes');

        if ($curStatus === 'Pending') {
            if (!in_array($status, ['Dispatched', 'Cancelled'], true)) {
                return redirect()->back()->with('error', 'Pending tracking can only be marked Dispatched or Cancelled.');
            }
        } else {
            $allowedAfterDispatch = ['Dispatched', 'In Transit', 'Out for Delivery', 'Delivered', 'Returned', 'Cancelled'];
            if (!in_array($status, $allowedAfterDispatch, true)) {
                return redirect()->back()->with('error', 'Invalid tracking status.');
            }
        }

        if ($status === 'Delivered' && $deliveredDate === '') {
            $deliveredDate = date('Y-m-d');
        }

        $update = [
            'status'         => $status,
            'delivered_date' => $deliveredDate !== '' ? $deliveredDate : null,
        ];

        // Dispatch & Waybill details can only be entered in modal when transitioning from Pending -> Dispatched
        if ($curStatus === 'Pending' && $status === 'Dispatched') {
            $trackingNo   = trim((string) ($this->request->getPost('tracking_number') ?? ''));
            $dispatchDate = trim((string) ($this->request->getPost('dispatch_date') ?? ''));
            $expectedDate = trim((string) ($this->request->getPost('expected_date') ?? ''));
            $trType       = trim((string) ($this->request->getPost('transport_type') ?? ''));
            $courier      = trim((string) ($this->request->getPost('courier_transport') ?? ''));

            if ($trackingNo === '' || $dispatchDate === '') {
                return redirect()->back()->with('error', 'Waybill / Tracking # and Dispatch Date are required when dispatching.');
            }

            $uploadRes = $this->handleCustomWaybillUpload($row);
            if (!$uploadRes['ok']) {
                return redirect()->back()->with('error', $uploadRes['error']);
            }

            $update['transport_type']    = $trType !== '' ? $trType : ($row['transport_type'] ?? null);
            $update['courier_transport'] = $courier !== '' ? $courier : ($row['courier_transport'] ?? null);
            $update['tracking_number']   = $trackingNo;
            $update['dispatch_date']     = $dispatchDate;
            $update['expected_date']     = $expectedDate !== '' ? $expectedDate : ($row['expected_date'] ?? null);
            if ($uploadRes['filename'] !== null) {
                $update['waybill_image'] = $uploadRes['filename'];
            }
        }

        if ($notes !== null) {
            $update['notes'] = trim((string) $notes) ?: null;
        }

        $this->customModel->update($id, $update);
        return redirect()->back()->with('success', 'Tracking status updated to ' . $status . '.');
    }

    public function updateStatus(string $source, int $id)
    {
        if ($source === 'custom') {
            return $this->updateCustomStatus($id);
        }

        $db            = db_connect();
        $status        = trim((string) ($this->request->getPost('status') ?? ''));
        $deliveredDate = trim((string) ($this->request->getPost('delivered_date') ?? ''));
        $notes         = $this->request->getPost('notes');

        if ($status === 'Delivered' && $deliveredDate === '') {
            $deliveredDate = date('Y-m-d');
        }

        if ($source === 'parcel') {
            $allowed = ['Pending', 'Booked', 'In Transit', 'Delivered', 'Cancelled'];
            if (!in_array($status, $allowed, true)) {
                return redirect()->back()->with('error', 'Invalid parcel delivery status.');
            }
            $inv = $db->table('invoices')->where('id', $id)->get()->getRowArray();
            if (!$inv) {
                return redirect()->back()->with('error', 'Invoice not found.');
            }
            $update = [
                'delivery_status' => $status,
                'delivered_date'  => $deliveredDate !== '' ? $deliveredDate : null,
            ];
            if (in_array($status, ['Booked', 'In Transit', 'Delivered'], true) && ($inv['status'] ?? '') === 'Draft') {
                $update['status'] = 'Open';
            }
            $db->table('invoices')->where('id', $id)->update($update);
            return redirect()->back()->with('success', 'Parcel tracking status updated to ' . $status . '.');
        }

        if ($source === 'quotation_parcel') {
            \App\Models\QuotationModel::ensureTrackingColumns();
            $allowed = ['Pending', 'Booked', 'In Transit', 'Delivered', 'Cancelled'];
            if (!in_array($status, $allowed, true)) {
                return redirect()->back()->with('error', 'Invalid quotation parcel delivery status.');
            }
            $qRow = $db->table('quotations')->where('id', $id)->get()->getRowArray();
            if (!$qRow) {
                return redirect()->back()->with('error', 'Quotation not found.');
            }
            $db->table('quotations')->where('id', $id)->update([
                'delivery_status' => $status,
                'delivered_date'  => $deliveredDate !== '' ? $deliveredDate : null,
            ]);
            return redirect()->back()->with('success', 'Quotation parcel tracking status updated to ' . $status . '.');
        }

        if ($source === 'doc') {
            $allowed = ['Pending', 'Dispatched', 'Delivered', 'Returned', 'Not Needed'];
            if (!in_array($status, $allowed, true)) {
                return redirect()->back()->with('error', 'Invalid document tracking status.');
            }
            $inv = $db->table('invoices')->where('id', $id)->get()->getRowArray();
            if (!$inv) {
                return redirect()->back()->with('error', 'Invoice not found.');
            }
            $db->table('invoices')->where('id', $id)->update([
                'doc_status'        => $status,
                'doc_received_date' => $deliveredDate !== '' ? $deliveredDate : null,
            ]);
            return redirect()->back()->with('success', 'Document tracking status updated to ' . $status . '.');
        }

        if ($source === 'return_shipment') {
            $allowed = ['Pending', 'Dispatched', 'In Transit', 'Delivered', 'Cancelled'];
            if (!in_array($status, $allowed, true)) {
                return redirect()->back()->with('error', 'Invalid return shipment status.');
            }
            $rs = $db->table('return_shipments')->where('id', $id)->get()->getRowArray();
            if (!$rs) {
                return redirect()->back()->with('error', 'Return shipment not found.');
            }
            $update = ['delivery_status' => $status];
            if ($notes !== null) {
                $update['notes'] = trim((string) $notes) ?: null;
            }
            $db->table('return_shipments')->where('id', $id)->update($update);
            return redirect()->back()->with('success', 'Return shipment status updated to ' . $status . '.');
        }

        return redirect()->back()->with('error', 'Unknown tracking type.');
    }

    protected function resolveLabelData(string $source, int $id): ?array
    {
        $db = db_connect();
        if ($source === 'parcel' || $source === 'doc') {
            $inv = $db->table('invoices i')
                ->select('i.id, i.invoice_number, i.customer_id, c.name as customer_name, c.phone as customer_phone, c.whatsapp_number as customer_whatsapp')
                ->join('customers c', 'c.id = i.customer_id', 'left')
                ->where('i.id', $id)
                ->get()
                ->getRowArray();
            if (!$inv) {
                return null;
            }

            $addr = $db->table('addresses a')
                ->select('a.address_line1, a.address_line2, a.city, a.pincode, s.name as state_name')
                ->join('states s', 's.id = a.state_id', 'left')
                ->where('a.owner_id', (int) ($inv['customer_id'] ?? 0))
                ->where('a.owner_type', 'customer')
                ->where('a.is_active', 1)
                ->orderBy("CASE WHEN a.address_type = 'shipping' THEN 0 ELSE 1 END", '', false)
                ->get()
                ->getRowArray();

            $addrParts = $addr ? array_filter([
                trim((string) ($addr['address_line1'] ?? '')),
                trim((string) ($addr['address_line2'] ?? '')),
                trim((string) ($addr['city'] ?? '')),
                trim((string) ($addr['state_name'] ?? '')),
                trim((string) ($addr['pincode'] ?? '')),
            ]) : [];

            $phones = array_unique(array_filter([
                trim((string) ($inv['customer_phone'] ?? '')),
                trim((string) ($inv['customer_whatsapp'] ?? '')),
            ]));

            return [
                'doc_number'    => $inv['invoice_number'] ?? '',
                'party_name'    => $inv['customer_name'] ?? '',
                'party_phone'   => implode(' / ', $phones),
                'party_address' => implode(', ', $addrParts),
            ];
        }

        if ($source === 'quotation_parcel') {
            $q = $db->table('quotations q')
                ->select('q.id, q.quotation_number, q.customer_id, c.name as customer_name, c.phone as customer_phone, c.whatsapp_number as customer_whatsapp')
                ->join('customers c', 'c.id = q.customer_id', 'left')
                ->where('q.id', $id)
                ->get()
                ->getRowArray();
            if (!$q) {
                return null;
            }
            $addr = $db->table('addresses a')
                ->select('a.address_line1, a.address_line2, a.city, a.pincode, s.name as state_name')
                ->join('states s', 's.id = a.state_id', 'left')
                ->where('a.owner_id', (int) ($q['customer_id'] ?? 0))
                ->where('a.owner_type', 'customer')
                ->where('a.is_active', 1)
                ->orderBy("CASE WHEN a.address_type = 'shipping' THEN 0 ELSE 1 END", '', false)
                ->get()
                ->getRowArray();
            $addrParts = $addr ? array_filter([
                trim((string) ($addr['address_line1'] ?? '')),
                trim((string) ($addr['address_line2'] ?? '')),
                trim((string) ($addr['city'] ?? '')),
                trim((string) ($addr['state_name'] ?? '')),
                trim((string) ($addr['pincode'] ?? '')),
            ]) : [];
            $phones = array_unique(array_filter([
                trim((string) ($q['customer_phone'] ?? '')),
                trim((string) ($q['customer_whatsapp'] ?? '')),
            ]));
            return [
                'doc_number'    => $q['quotation_number'] ?? '',
                'party_name'    => $q['customer_name'] ?? '',
                'party_phone'   => implode(' / ', $phones),
                'party_address' => implode(', ', $addrParts),
            ];
        }

        if ($source === 'return_shipment') {
            $rs = $db->table('return_shipments rs')
                ->select('rs.id, rs.reference_no, rs.vendor_id, v.name as vendor_name, v.phone as vendor_phone, v.whatsapp_number as vendor_whatsapp')
                ->join('vendors v', 'v.id = rs.vendor_id', 'left')
                ->where('rs.id', $id)
                ->get()
                ->getRowArray();
            if (!$rs) {
                return null;
            }

            $addr = $db->table('addresses a')
                ->select('a.address_line1, a.address_line2, a.city, a.pincode, s.name as state_name')
                ->join('states s', 's.id = a.state_id', 'left')
                ->where('a.owner_id', (int) ($rs['vendor_id'] ?? 0))
                ->where('a.owner_type', 'vendor')
                ->where('a.is_active', 1)
                ->get()
                ->getRowArray();

            $addrParts = $addr ? array_filter([
                trim((string) ($addr['address_line1'] ?? '')),
                trim((string) ($addr['address_line2'] ?? '')),
                trim((string) ($addr['city'] ?? '')),
                trim((string) ($addr['state_name'] ?? '')),
                trim((string) ($addr['pincode'] ?? '')),
            ]) : [];

            $phones = array_unique(array_filter([
                trim((string) ($rs['vendor_phone'] ?? '')),
                trim((string) ($rs['vendor_whatsapp'] ?? '')),
            ]));

            return [
                'doc_number'    => $rs['reference_no'] ?: ('RS-' . $rs['id']),
                'party_name'    => $rs['vendor_name'] ?? '',
                'party_phone'   => implode(' / ', $phones),
                'party_address' => implode(', ', $addrParts),
            ];
        }

        if ($source === 'custom') {
            $ct = $this->customModel->find($id);
            if (!$ct) {
                return null;
            }
            return [
                'doc_number'    => $ct['tracking_title'] ?? '',
                'party_name'    => $ct['party_name'] ?? '',
                'party_phone'   => $ct['party_phone'] ?? '',
                'party_address' => $ct['party_address'] ?? '',
            ];
        }

        return null;
    }

    public function printLabel(string $source, int $id)
    {
        $label = $this->resolveLabelData($source, $id);
        if (!$label) {
            return redirect()->to('all_tracking')->with('error', 'Tracking record not found.');
        }

        return view('all_tracking/print_label', [
            'title' => 'Address Label - ' . $label['doc_number'],
            'label' => $label,
        ]);
    }

    public function printMultipleLabels()
    {
        $rawItems = trim((string) ($this->request->getGet('items') ?: $this->request->getPost('items') ?: ''));
        $tokens   = array_filter(array_map('trim', explode(',', $rawItems)));
        $labels   = [];

        foreach ($tokens as $tok) {
            if (!str_contains($tok, ':')) {
                continue;
            }
            [$src, $idStr] = explode(':', $tok, 2);
            $id = (int) $idStr;
            if ($id <= 0) {
                continue;
            }
            $data = $this->resolveLabelData(trim($src), $id);
            if ($data) {
                $labels[] = $data;
            }
        }

        if (empty($labels)) {
            return $this->response->setStatusCode(400)->setBody('Please select at least one tracking record to print labels.');
        }

        return view('all_tracking/print_labels_bulk', [
            'title'  => 'Print Address Labels (' . count($labels) . ')',
            'labels' => $labels,
        ]);
    }
}
