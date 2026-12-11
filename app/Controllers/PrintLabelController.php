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
            ->select('v.id, v.name, v.phone, v.whatsapp_number')
            ->where('v.status', 'Active')
            ->orderBy('v.name', 'ASC')
            ->get()
            ->getResultArray();

        $customerRows = $db->table('customers c')
            ->select('c.id, c.name, c.phone, c.whatsapp_number')
            ->where('c.status', 'Active')
            ->orderBy('c.name', 'ASC')
            ->get()
            ->getResultArray();

        $addressRows = $db->table('addresses a')
            ->select('a.owner_id, a.owner_type, a.address_type, a.address_line1, a.address_line2, a.city, a.pincode, s.name as state_name')
            ->join('states s', 's.id = a.state_id', 'left')
            ->whereIn('a.owner_type', ['vendor', 'customer'])
            ->where('a.is_active', 1)
            ->orderBy("CASE WHEN a.address_type = 'shipping' THEN 0 ELSE 1 END", '', false)
            ->get()
            ->getResultArray();

        $addressByParty = [];
        foreach ($addressRows as $addr) {
            $ownerType = strtolower(trim((string) ($addr['owner_type'] ?? '')));
            $ownerId   = (int) ($addr['owner_id'] ?? 0);
            if ($ownerId <= 0 || ($ownerType !== 'vendor' && $ownerType !== 'customer')) {
                continue;
            }
            $key = $ownerType . ':' . $ownerId;
            if (isset($addressByParty[$key])) {
                continue;
            }

            $streetParts = array_filter([
                trim((string) ($addr['address_line1'] ?? '')),
                trim((string) ($addr['address_line2'] ?? '')),
            ]);
            $city    = trim((string) ($addr['city'] ?? ''));
            $pincode = trim((string) ($addr['pincode'] ?? ''));
            $state   = trim((string) ($addr['state_name'] ?? ''));

            if ($city !== '' && $pincode !== '') {
                $cityPincode = $city . ' - ' . $pincode;
            } else {
                $cityPincode = $city !== '' ? $city : $pincode;
            }

            $addressByParty[$key] = [
                'street'       => implode(', ', $streetParts),
                'city_pincode' => $cityPincode,
                'state'        => $state,
                'city'         => $city,
            ];
        }

        $parties = [];

        foreach ($vendorRows as $v) {
            $key = 'vendor:' . (int) $v['id'];
            $phones = array_unique(array_filter([
                trim((string) ($v['phone'] ?? '')),
                trim((string) ($v['whatsapp_number'] ?? '')),
            ]));
            $addr = $addressByParty[$key] ?? ['street' => '', 'city_pincode' => '', 'state' => '', 'city' => ''];
            $parties[] = [
                'key'          => $key,
                'type'         => 'vendor',
                'type_label'   => 'Vendor',
                'id'           => (int) $v['id'],
                'name'         => (string) ($v['name'] ?? ''),
                'phone'        => implode(' / ', $phones),
                'street'       => $addr['street'],
                'city_pincode' => $addr['city_pincode'],
                'state'        => $addr['state'],
                'city'         => $addr['city'],
            ];
        }

        foreach ($customerRows as $c) {
            $key = 'customer:' . (int) $c['id'];
            $phones = array_unique(array_filter([
                trim((string) ($c['phone'] ?? '')),
                trim((string) ($c['whatsapp_number'] ?? '')),
            ]));
            $addr = $addressByParty[$key] ?? ['street' => '', 'city_pincode' => '', 'state' => '', 'city' => ''];
            $parties[] = [
                'key'          => $key,
                'type'         => 'customer',
                'type_label'   => 'Customer',
                'id'           => (int) $c['id'],
                'name'         => (string) ($c['name'] ?? ''),
                'phone'        => implode(' / ', $phones),
                'street'       => $addr['street'],
                'city_pincode' => $addr['city_pincode'],
                'state'        => $addr['state'],
                'city'         => $addr['city'],
            ];
        }

        return view('print_labels/index', [
            'title'   => 'Print Label',
            'parties' => $parties,
        ]);
    }
}
