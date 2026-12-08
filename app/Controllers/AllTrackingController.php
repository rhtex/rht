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
            $s = strtolower((string) ($r['status'] ?? 'pending'));
            if (str_contains($s, 'deliver') || str_contains($s, 'receiv')) {
                $stats['delivered']++;
            } elseif (str_contains($s, 'transit') || str_contains($s, 'dispatch') || str_contains($s, 'book') || str_contains($s, 'ship')) {
                $stats['in_transit']++;
            } else {
                $stats['pending']++;
            }
        }

        return view('all_tracking/index', [
            'title'     => 'All Tracking',
            'activeTab' => $activeTab,
            'tabCounts' => $tabCounts,
            'rows'      => $rows,
            'stats'     => $stats,
            'filters'   => $filters,
        ]);
    }

    protected function applySearchAndStatusFilter(array $rows, array $filters): array
    {
        $search = strtolower($filters['search'] ?? '');
        $status = strtolower($filters['status'] ?? '');
        $from   = $filters['from_date'] ?? '';
        $to     = $filters['to_date'] ?? '';

        return array_values(array_filter($rows, static function ($r) use ($search, $status, $from, $to) {
            if ($status !== '' && strtolower((string) ($r['status'] ?? '')) !== $status) {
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
        $rows = $db->table('invoices i')
            ->select('i.id, i.invoice_number, i.invoice_date, i.transport_name, i.waybill_number, i.waybill_date, i.delivery_status, i.delivered_date, i.created_at, c.name as customer_name')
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
            $out[] = [
                'source'            => 'parcel',
                'source_label'      => 'Parcel Tracking',
                'id'                => (int) $r['id'],
                'doc_number'        => $r['invoice_number'],
                'sub_ref'           => 'Invoice Parcel',
                'party_name'        => $r['customer_name'] ?: '-',
                'courier_transport' => $r['transport_name'] ?: '-',
                'tracking_number'   => $r['waybill_number'] ?: '',
                'dispatch_date'     => $r['waybill_date'] ?: $r['invoice_date'],
                'delivered_date'    => $r['delivered_date'] ?? null,
                'status'            => $r['delivery_status'] ?: 'Pending',
                'notes'             => '',
                'created_at'        => $r['created_at'],
                'view_url'          => site_url('invoices/view/' . $r['id']),
                'module_url'        => site_url('invoices/tracking'),
            ];
        }

        return $this->applySearchAndStatusFilter($out, $filters);
    }

    protected function fetchDocTrackings(array $filters): array
    {
        $db = db_connect();
        $rows = $db->table('invoices i')
            ->select('i.id, i.invoice_number, i.invoice_date, i.doc_courier_name, i.doc_tracking_number, i.doc_dispatched_date, i.doc_status, i.doc_received_date, i.created_at, c.name as customer_name')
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
            $out[] = [
                'source'            => 'doc',
                'source_label'      => 'Invoice Doc Tracking',
                'id'                => (int) $r['id'],
                'doc_number'        => $r['invoice_number'],
                'sub_ref'           => 'Document Courier',
                'party_name'        => $r['customer_name'] ?: '-',
                'courier_transport' => $r['doc_courier_name'] ?: '-',
                'tracking_number'   => $r['doc_tracking_number'] ?: '',
                'dispatch_date'     => $r['doc_dispatched_date'] ?: $r['invoice_date'],
                'delivered_date'    => $r['doc_received_date'] ?? null,
                'status'            => $r['doc_status'] ?: 'Pending',
                'notes'             => '',
                'created_at'        => $r['created_at'],
                'view_url'          => site_url('invoices/view/' . $r['id']),
                'module_url'        => site_url('invoices/doc-tracking'),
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

    public function saveCustom()
    {
        $post  = $this->request->getPost();
        $id    = (int) ($post['id'] ?? 0);
        $title = trim((string) ($post['tracking_title'] ?? ''));

        if ($title === '') {
            return redirect()->to('all_tracking?tab=custom')->with('error', 'Tracking title is required.');
        }

        $data = [
            'tracking_title'    => $title,
            'reference_no'      => trim((string) ($post['reference_no'] ?? '')) ?: null,
            'party_name'        => trim((string) ($post['party_name'] ?? '')) ?: null,
            'party_phone'       => trim((string) ($post['party_phone'] ?? '')) ?: null,
            'party_address'     => trim((string) ($post['party_address'] ?? '')) ?: null,
            'courier_transport' => trim((string) ($post['courier_transport'] ?? '')) ?: null,
            'tracking_number'   => trim((string) ($post['tracking_number'] ?? '')) ?: null,
            'dispatch_date'     => !empty($post['dispatch_date']) ? $post['dispatch_date'] : null,
            'expected_date'     => !empty($post['expected_date']) ? $post['expected_date'] : null,
            'delivered_date'    => !empty($post['delivered_date']) ? $post['delivered_date'] : null,
            'status'            => trim((string) ($post['status'] ?? 'Pending')),
            'notes'             => trim((string) ($post['notes'] ?? '')) ?: null,
        ];

        if ($id > 0) {
            $this->customModel->update($id, $data);
            return redirect()->to('all_tracking?tab=custom')->with('success', 'Custom tracking updated successfully.');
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

        $this->customModel->delete($id);
        return redirect()->to('all_tracking?tab=custom')->with('success', 'Custom tracking deleted.');
    }

    public function printLabel(string $source, int $id)
    {
        $db = db_connect();
        $label = [
            'source_label'      => 'Shipping Label',
            'doc_number'        => '',
            'party_name'        => '',
            'party_phone'       => '',
            'party_address'     => '',
            'courier_transport' => '',
            'tracking_number'   => '',
            'dispatch_date'     => '',
            'notes'             => '',
        ];

        if ($source === 'parcel' || $source === 'doc') {
            $inv = $db->table('invoices i')
                ->select('i.*, c.name as customer_name, c.phone as customer_phone, c.whatsapp_number as customer_whatsapp')
                ->join('customers c', 'c.id = i.customer_id', 'left')
                ->where('i.id', $id)
                ->get()
                ->getRowArray();

            if (!$inv) {
                return redirect()->to('all_tracking')->with('error', 'Invoice not found.');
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

            $label['source_label']      = $source === 'doc' ? 'Document Courier Label' : 'Parcel Shipping Label';
            $label['doc_number']        = $inv['invoice_number'] ?? '';
            $label['party_name']        = $inv['customer_name'] ?? '';
            $label['party_phone']       = implode(' / ', $phones);
            $label['party_address']     = implode(', ', $addrParts);
            $label['courier_transport'] = $source === 'doc'
                ? ($inv['doc_courier_name'] ?: ($inv['transport_name'] ?? ''))
                : ($inv['transport_name'] ?? '');
            $label['tracking_number']   = $source === 'doc'
                ? ($inv['doc_tracking_number'] ?: ($inv['waybill_number'] ?? ''))
                : ($inv['waybill_number'] ?? '');
            $label['dispatch_date']     = $source === 'doc'
                ? ($inv['doc_dispatched_date'] ?: ($inv['invoice_date'] ?? ''))
                : ($inv['waybill_date'] ?: ($inv['invoice_date'] ?? ''));
            $label['notes']             = !empty($inv['bales_count']) ? ('Bales: ' . $inv['bales_count']) : '';
        } elseif ($source === 'return_shipment') {
            $rs = $db->table('return_shipments rs')
                ->select('rs.*, v.name as vendor_name, v.phone as vendor_phone, v.whatsapp_number as vendor_whatsapp')
                ->join('vendors v', 'v.id = rs.vendor_id', 'left')
                ->where('rs.id', $id)
                ->get()
                ->getRowArray();

            if (!$rs) {
                return redirect()->to('all_tracking')->with('error', 'Return shipment not found.');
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

            $label['source_label']      = 'Return Shipment Label';
            $label['doc_number']        = $rs['reference_no'] ?: ('RS-' . $rs['id']);
            $label['party_name']        = $rs['vendor_name'] ?? '';
            $label['party_phone']       = implode(' / ', $phones);
            $label['party_address']     = implode(', ', $addrParts);
            $label['courier_transport'] = $rs['transport_name'] ?? '';
            $label['tracking_number']   = $rs['waybill_number'] ?? '';
            $label['dispatch_date']     = $rs['waybill_date'] ?: ($rs['return_date'] ?? '');
            $label['notes']             = $rs['notes'] ?? '';
        } elseif ($source === 'custom') {
            $ct = $this->customModel->find($id);
            if (!$ct) {
                return redirect()->to('all_tracking')->with('error', 'Custom tracking not found.');
            }

            $label['source_label']      = 'Custom Shipping Label';
            $label['doc_number']        = trim(($ct['tracking_title'] ?? '') . (!empty($ct['reference_no']) ? ' (' . $ct['reference_no'] . ')' : ''));
            $label['party_name']        = $ct['party_name'] ?? '';
            $label['party_phone']       = $ct['party_phone'] ?? '';
            $label['party_address']     = $ct['party_address'] ?? '';
            $label['courier_transport'] = $ct['courier_transport'] ?? '';
            $label['tracking_number']   = $ct['tracking_number'] ?? '';
            $label['dispatch_date']     = $ct['dispatch_date'] ?? '';
            $label['notes']             = $ct['notes'] ?? '';
        } else {
            return redirect()->to('all_tracking')->with('error', 'Unsupported tracking type.');
        }

        return view('all_tracking/print_label', [
            'title'         => 'Address Label - ' . $label['doc_number'],
            'label'         => $label,
            'fromName'      => get_setting('company_print_name', get_setting('org_name', get_setting('app_name', 'RASI HANDLOOM TEXTILES'))),
            'fromAddress'   => trim(implode(', ', array_filter([
                get_setting('company_print_address', get_setting('company_address_1', '')),
                get_setting('company_city', ''),
                get_setting('company_state', ''),
                get_setting('company_pincode', ''),
            ]))),
            'fromPhone'     => get_setting('company_phone', ''),
            'fromGstin'     => get_setting('company_print_gstin', get_setting('company_gstin', '')),
        ]);
    }
}
