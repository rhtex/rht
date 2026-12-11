<?php

namespace App\Controllers;

class PrintLabelController extends BaseController
{
    /**
     * Render the Print Label configuration and live preview page under Operations.
     */
    public function index()
    {
        $db = \Config\Database::connect();

        $vendorRows = $db->table('vendors v')
            ->select('v.id, v.name, v.phone, v.whatsapp_number, v.status')
            ->where('v.status', 'Active')
            ->orderBy('v.name', 'ASC')
            ->get()
            ->getResultArray();

        $addressRows = $db->table('addresses a')
            ->select('a.owner_id, a.address_type, a.address_line1, a.address_line2, a.city, a.pincode, s.name as state_name')
            ->join('states s', 's.id = a.state_id', 'left')
            ->where('a.owner_type', 'vendor')
            ->where('a.is_active', 1)
            ->orderBy("CASE WHEN a.address_type = 'shipping' THEN 0 ELSE 1 END", '', false)
            ->get()
            ->getResultArray();

        $addressByVendor = [];
        foreach ($addressRows as $addr) {
            $vid = (int) ($addr['owner_id'] ?? 0);
            if ($vid <= 0 || isset($addressByVendor[$vid])) {
                continue;
            }
            $parts = array_filter([
                trim((string) ($addr['address_line1'] ?? '')),
                trim((string) ($addr['address_line2'] ?? '')),
                trim((string) ($addr['city'] ?? '')),
                trim((string) ($addr['state_name'] ?? '')),
                trim((string) ($addr['pincode'] ?? '')),
            ]);
            $addressByVendor[$vid] = [
                'address' => implode(', ', $parts),
                'city'    => trim((string) ($addr['city'] ?? '')),
            ];
        }

        $vendors = [];
        foreach ($vendorRows as $v) {
            $vid = (int) $v['id'];
            $phones = array_unique(array_filter([
                trim((string) ($v['phone'] ?? '')),
                trim((string) ($v['whatsapp_number'] ?? '')),
            ]));
            $vendors[] = [
                'id'      => $vid,
                'name'    => (string) ($v['name'] ?? ''),
                'phone'   => implode(' / ', $phones),
                'address' => $addressByVendor[$vid]['address'] ?? '',
                'city'    => $addressByVendor[$vid]['city'] ?? '',
            ];
        }

        return view('print_labels/index', [
            'title'   => 'Print Label',
            'vendors' => $vendors,
        ]);
    }
}
