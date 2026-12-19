<?php

namespace App\Controllers;

use App\Models\CustomerModel;
use App\Models\EwayBillModel;
use App\Models\InvoiceModel;
use App\Models\SalesReturnModel;
use App\Models\ReturnShipmentModel;
use App\Models\StateModel;
use App\Models\TransportModel;
use App\Models\VehicleModel;

class EwayBillController extends BaseController
{
    protected EwayBillModel $ewayModel;
    protected InvoiceModel $invoiceModel;
    protected SalesReturnModel $returnModel;
    protected CustomerModel $customerModel;
    protected TransportModel $transportModel;
    protected StateModel $stateModel;
    protected VehicleModel $vehicleModel;

    public function __construct()
    {
        $this->ewayModel      = new EwayBillModel();
        $this->invoiceModel   = new InvoiceModel();
        $this->returnModel    = new SalesReturnModel();
        $this->customerModel  = new CustomerModel();
        $this->transportModel = new TransportModel();
        $this->stateModel     = new StateModel();
        $this->vehicleModel   = new VehicleModel();
    }

    /**
     * e-Way Bill Console Dashboard
     */
    public function index()
    {
        $db = \Config\Database::connect();

        $statusFilter = $this->request->getGet('status');
        $search       = trim((string) $this->request->getGet('search'));

        // If explicitly filtering by 'failed', show failed error-history rows from eway_bills
        if ($statusFilter === 'failed') {
            $builder = $db->table('eway_bills')
                ->select('eway_bills.*, invoices.ewaybill_number AS invoice_ewaybill_number')
                ->join('invoices', "invoices.id = eway_bills.document_id AND eway_bills.document_type = 'invoice'", 'left')
                ->where('eway_bills.status', 'failed');
            if ($search !== '') {
                $builder->groupStart()
                    ->like('eway_bills.ewaybill_number', $search)
                    ->orLike('eway_bills.document_number', $search)
                    ->orLike('eway_bills.vehicle_number', $search)
                    ->orLike('eway_bills.transporter_name', $search)
                    ->groupEnd();
            }
            $records = $builder->orderBy('eway_bills.document_number', 'DESC')->orderBy('eway_bills.id', 'DESC')->limit(100)->get()->getResultArray();
        } else {
            // Load latest non-failed eway_bill per invoice
            $ewbRows = $db->table('eway_bills')
                ->where('document_type', 'invoice')
                ->where('status !=', 'failed')
                ->orderBy("CASE WHEN status IN ('generated','part_a_generated','draft') THEN 0 ELSE 1 END", 'ASC', false)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            $ewbByInvoiceId = [];
            foreach ($ewbRows as $er) {
                $docId = (int) ($er['document_id'] ?? 0);
                if ($docId > 0 && !isset($ewbByInvoiceId[$docId])) {
                    $ewbByInvoiceId[$docId] = $er;
                }
            }

            // Query all non-Void, non-Draft invoices (latest first)
            $invBuilder = $db->table('invoices')
                ->select('invoices.id, invoices.invoice_number, invoices.invoice_date, invoices.ewaybill_number, invoices.transport_name, invoices.total_amount, ship_addr.city AS shipping_city, bill_addr.city AS customer_city')
                ->join('addresses AS ship_addr', "ship_addr.owner_id = invoices.customer_id AND ship_addr.owner_type = 'customer' AND ship_addr.address_type = 'shipping'", 'left')
                ->join('addresses AS bill_addr', "bill_addr.owner_id = invoices.customer_id AND bill_addr.owner_type = 'customer' AND bill_addr.address_type = 'billing'", 'left')
                ->whereNotIn('invoices.status', ['Void', 'Draft']);

            if ($search !== '') {
                $matchingEwbInvIds = [];
                foreach ($ewbByInvoiceId as $docId => $er) {
                    if (
                        stripos((string) ($er['ewaybill_number'] ?? ''), $search) !== false ||
                        stripos((string) ($er['vehicle_number'] ?? ''), $search) !== false ||
                        stripos((string) ($er['transporter_name'] ?? ''), $search) !== false
                    ) {
                        $matchingEwbInvIds[] = $docId;
                    }
                }
                $invBuilder->groupStart()
                    ->like('invoices.invoice_number', $search)
                    ->orLike('invoices.ewaybill_number', $search);
                if (!empty($matchingEwbInvIds)) {
                    $invBuilder->orWhereIn('invoices.id', $matchingEwbInvIds);
                }
                $invBuilder->groupEnd();
            }

            // Fetch enough invoices to satisfy status filter up to 100 rows
            $invLimit = empty($statusFilter) ? 100 : 1000;
            $invRows  = $invBuilder
                ->orderBy('invoices.invoice_number', 'DESC')
                ->orderBy('invoices.id', 'DESC')
                ->limit($invLimit)
                ->get()
                ->getResultArray();

            $defaultFromPlace = get_setting('company_city', 'Namakkal');
            $records = [];
            foreach ($invRows as $inv) {
                $invId = (int) $inv['id'];
                if (isset($ewbByInvoiceId[$invId])) {
                    $row = $ewbByInvoiceId[$invId];
                    $row['invoice_ewaybill_number'] = $inv['ewaybill_number'] ?? '';
                    if (($row['status'] ?? '') === 'draft' && empty($row['ewaybill_number']) && empty($row['invoice_ewaybill_number'])) {
                        $row['status'] = 'not_generated';
                    }
                } else {
                    $hasEwb = !empty($inv['ewaybill_number']);
                    $row = [
                        'id'                      => null,
                        'document_type'           => 'invoice',
                        'document_id'             => $invId,
                        'document_number'         => $inv['invoice_number'],
                        'document_date'           => $inv['invoice_date'],
                        'ewaybill_number'         => $inv['ewaybill_number'] ?? '',
                        'invoice_ewaybill_number' => $inv['ewaybill_number'] ?? '',
                        'ewaybill_date'           => null,
                        'valid_until'             => null,
                        'vehicle_number'          => '',
                        'transporter_name'        => $inv['transport_name'] ?? '',
                        'from_place'              => $defaultFromPlace,
                        'to_place'                => !empty($inv['shipping_city']) ? $inv['shipping_city'] : ($inv['customer_city'] ?? '-'),
                        'distance_km'             => 0,
                        'total_amount'            => $inv['total_amount'],
                        'status'                  => $hasEwb ? 'generated' : 'not_generated',
                        'error_message'           => null,
                    ];
                }

                if (!empty($statusFilter) && ($row['status'] ?? '') !== $statusFilter) {
                    continue;
                }

                $records[] = $row;
                if (count($records) >= 100) {
                    break;
                }
            }
        }

        // Track documents that already have an active (non-cancelled) E-Way Bill
        $activeDocKeys = [];
        $activeRows    = $db->table('eway_bills')
            ->select('document_type, document_id')
            ->whereIn('status', ['generated', 'part_a_generated'])
            ->get()
            ->getResultArray();
        foreach ($activeRows as $ar) {
            $activeDocKeys[$ar['document_type'] . ':' . (int) $ar['document_id']] = true;
        }
        $invActive = $db->table('invoices')
            ->select('id')
            ->where('ewaybill_number IS NOT NULL')
            ->where('ewaybill_number !=', '')
            ->get()
            ->getResultArray();
        foreach ($invActive as $ir) {
            $activeDocKeys['invoice:' . (int) $ir['id']] = true;
        }

        // Summary counts (Current Month, excluding failed error history)
        $currentMonth = date('Y-m');
        $monthWhere   = "DATE_FORMAT(COALESCE(ewaybill_date, document_date, created_at), '%Y-%m') = " . $db->escape($currentMonth);
        $counts = [
            'total'             => $db->table('eway_bills')->where($monthWhere, null, false)->where('status !=', 'failed')->countAllResults(),
            'generated'         => $db->table('eway_bills')->where($monthWhere, null, false)->where('status', 'generated')->countAllResults(),
            'part_a_generated'  => $db->table('eway_bills')->where($monthWhere, null, false)->where('status', 'part_a_generated')->countAllResults(),
            'cancelled'         => $db->table('eway_bills')->where($monthWhere, null, false)->where('status', 'cancelled')->countAllResults(),
            'failed'            => $db->table('eway_bills')->where($monthWhere, null, false)->where('status', 'failed')->countAllResults(),
        ];

        return view('eway_bills/index', [
            'title'         => 'e-Way Bill Management Console',
            'records'       => $records,
            'counts'        => $counts,
            'statusFilter'  => $statusFilter,
            'search'        => $search,
            'activeDocKeys' => $activeDocKeys,
        ]);
    }


    /**
     * Cancel e-Way Bill
     */
    public function cancel($id)
    {
        return redirect()->back()->with('error', 'E-Way Bill API integration has been removed.');
    }


    /**
     * View Generated e-Way Bill Details
     */
    public function view($id)
    {
        $ewayBill = $this->ewayModel->find((int) $id);
        if (!$ewayBill) {
            return redirect()->to(site_url('eway_bills'))->with('error', 'e-Way Bill record not found.');
        }

        $activeForDoc = $this->ewayModel->getActiveByDocument((string) $ewayBill['document_type'], (int) $ewayBill['document_id']);
        $hasActiveEwb = $activeForDoc && in_array($activeForDoc['status'] ?? '', ['generated', 'part_a_generated'], true);

        return view('eway_bills/view', [
            'title'        => 'e-Way Bill #' . ($ewayBill['ewaybill_number'] ?: $ewayBill['document_number']),
            'ewayBill'     => $ewayBill,
            'hasActiveEwb' => $hasActiveEwb,
        ]);
    }

    /**
     * Print / PDF e-Way Bill in standard NIC / Zoho Books format
     */
    public function print($id)
    {
        $ewayBill = $this->ewayModel->find((int) $id);
        if (!$ewayBill) {
            return redirect()->to(site_url('eway_bills'))->with('error', 'e-Way Bill record not found.');
        }

        $viewData = self::buildPrintData($ewayBill);
        $viewData['auto_print'] = $this->request->getGet('format') === 'html';
        $ewbNo = $viewData['ewbNo'];

        if ($this->request->getGet('format') === 'html') {
            return view('eway_bills/print', $viewData);
        }

        try {
            $html = view('eway_bills/print', $viewData);
            return \App\Libraries\PdfRenderer::streamDocument('eway_bill', $html, 'EWayBill_' . ($ewbNo ?: $ewayBill['document_number']));
        } catch (\Throwable $e) {
            log_message('error', 'E-Way Bill PDF generation error: ' . $e->getMessage());
            return view('eway_bills/print', array_merge($viewData, ['auto_print' => true]));
        }
    }

    /**
     * Build view data required by eway_bills/print.php for a given e-Way Bill record.
     */
    public static function buildPrintData(array $ewayBill): array
    {
        $db           = \Config\Database::connect();
        $invoiceModel = new \App\Models\InvoiceModel();
        $customerModel = new \App\Models\CustomerModel();
        $stateModel   = new \App\Models\StateModel();
        $ewbNo        = trim((string) ($ewayBill['ewaybill_number'] ?? ''));

        // Resolve linked invoice, customer, and HSN codes
        $invoice    = null;
        $customer   = null;
        $hsnDisplay = '-';
        if (($ewayBill['document_type'] ?? '') === 'invoice' && !empty($ewayBill['document_id'])) {
            $invoice = $invoiceModel->getInvoiceById((int) $ewayBill['document_id']);
            if ($invoice) {
                if ($ewbNo === '' && !empty($invoice['ewaybill_number'])) {
                    $ewbNo = trim((string) $invoice['ewaybill_number']);
                }
                if (!empty($invoice['customer_id'])) {
                    $customer = $customerModel->find((int) $invoice['customer_id']);
                }
                $hsnRows = $db->table('invoice_items')
                    ->select('hsn_code')
                    ->where('invoice_id', (int) $ewayBill['document_id'])
                    ->where('hsn_code IS NOT NULL')
                    ->where('hsn_code !=', '')
                    ->get()
                    ->getResultArray();
                $distinctHsns = array_values(array_unique(array_filter(array_map(static fn($r) => trim((string) $r['hsn_code']), $hsnRows))));
                if (!empty($distinctHsns)) {
                    $extra = count($distinctHsns) - 1;
                    $hsnDisplay = $extra > 0 ? "{$distinctHsns[0]} - ( +{$extra} )" : $distinctHsns[0];
                }
            }
        }

        // State lookup by GST state code
        $stateNamesByCode = [];
        foreach ($stateModel->findAll() as $st) {
            if (!empty($st['gst_state_code'])) {
                $stateNamesByCode[str_pad((string) $st['gst_state_code'], 2, '0', STR_PAD_LEFT)] = strtoupper((string) $st['name']);
            }
        }

        $fromStateCode = str_pad((string) ($ewayBill['from_state_code'] ?: '33'), 2, '0', STR_PAD_LEFT);
        $toStateCode   = !empty($ewayBill['to_state_code']) ? str_pad((string) $ewayBill['to_state_code'], 2, '0', STR_PAD_LEFT) : '';

        $fromPlace   = trim((string) ($ewayBill['from_place'] ?: get_setting('company_city', 'Namakkal')));
        $fromState   = $stateNamesByCode[$fromStateCode] ?? '';
        $fromPin     = trim((string) ($ewayBill['from_pincode'] ?: get_setting('company_pincode', '')));
        $dispatchDisplay = trim($fromPlace . ($fromState !== '' ? ', ' . $fromState : '') . ($fromPin !== '' ? '-' . $fromPin : ''));

        $toPlace   = trim((string) ($ewayBill['to_place'] ?: ($invoice['shipping_city'] ?? ($invoice['customer_city'] ?? ''))));
        $toState   = $toStateCode !== '' ? ($stateNamesByCode[$toStateCode] ?? '') : '';
        $toPin     = trim((string) ($ewayBill['to_pincode'] ?: ($invoice['shipping_pincode'] ?? ($invoice['customer_pincode'] ?? ''))));
        $deliveryDisplay = trim($toPlace . ($toState !== '' ? ', ' . $toState : '') . ($toPin !== '' ? '-' . $toPin : '')) ?: '-';

        $supplierGstin = strtoupper(trim((string) get_setting('company_gstin', '')));
        $rawSupplier   = trim((string) get_setting('company_print_name', get_setting('org_name', get_setting('app_name', 'Rasi Handloom Textiles'))));
        $supplierName  = $rawSupplier !== '' ? strtoupper($rawSupplier) : '';
        $supplierDisplay = ($supplierGstin !== '' && $supplierName !== '')
            ? ($supplierGstin . ' - ' . $supplierName)
            : (trim($supplierGstin . $supplierName) ?: '-');

        $recipientGstin = trim((string) ($customer['gstin'] ?? ($invoice['customer_gstin'] ?? '')));
        $recipientName  = trim((string) ($customer['name'] ?? ($invoice['customer_name'] ?? '')));
        $recipientDisplay = trim(($recipientGstin !== '' ? $recipientGstin . ' - ' : '') . $recipientName) ?: '-';

        $transGstin = trim((string) ($ewayBill['transporter_registration_id'] ?? ''));
        $transName  = trim((string) ($ewayBill['transporter_name'] ?? ''));
        $transporterDisplay = trim(($transGstin !== '' ? $transGstin . ' - ' : '') . $transName) ?: '-';

        $ewbDateTs    = !empty($ewayBill['ewaybill_date']) ? strtotime((string) $ewayBill['ewaybill_date']) : false;
        $validUntilTs = !empty($ewayBill['valid_until']) ? strtotime((string) $ewayBill['valid_until']) : false;
        $docDateTs    = !empty($ewayBill['document_date']) ? strtotime((string) $ewayBill['document_date']) : false;

        $ewbDateFormatted    = $ewbDateTs !== false ? date('d/m/Y h:i:s A', $ewbDateTs) : '-';
        $validUntilFormatted = $validUntilTs !== false ? date('d/m/Y h:i:s A', $validUntilTs) : '-';
        $docDateFormatted    = $docDateTs !== false ? date('d/m/Y', $docDateTs) : '-';
        $distKm              = (int) ($ewayBill['distance_km'] ?? 0);
        $validFromFormatted  = $ewbDateTs !== false ? ($ewbDateFormatted . ($distKm > 0 ? " [{$distKm}Kms]" : '')) : '-';

        $statusMap = [
            'generated'        => 'Generated',
            'part_a_generated' => 'Part-A Generated',
            'cancelled'        => 'Cancelled',
            'expired'          => 'Expired',
            'draft'            => 'Draft',
            'failed'           => 'Failed',
        ];
        $ewbStatusFormatted = $statusMap[$ewayBill['status'] ?? ''] ?? ucfirst((string) ($ewayBill['status'] ?? '-'));

        $partBParts = array_filter([
            trim((string) ($ewayBill['vehicle_number'] ?? '')),
            trim((string) ($ewayBill['transporter_doc_number'] ?? '')) !== '' && trim((string) ($ewayBill['transporter_doc_number'] ?? '')) !== '-'
                ? trim((string) $ewayBill['transporter_doc_number']) . (!empty($ewayBill['transporter_doc_date']) ? ' (' . date('d/m/Y', strtotime((string) $ewayBill['transporter_doc_date'])) . ')' : '')
                : '',
        ]);
        $partBVehicleDoc = !empty($partBParts) ? implode(' / ', $partBParts) : '-';

        $reasonDisplay = trim(ucfirst((string) ($ewayBill['supply_type'] ?: 'Outward')) . ' - ' . ucfirst((string) ($ewayBill['sub_supply_type'] ?: 'Supply')));

        $qrText = $ewbNo !== ''
            ? ($ewbNo . '/' . ($supplierGstin ?: 'EWB') . '/' . ($ewbDateTs !== false ? date('d/m/Y', $ewbDateTs) : date('d/m/Y')))
            : ($ewayBill['document_number'] ?? 'EWB');
        $qrDataUri      = \App\Libraries\QrCodeGenerator::toDataUri($qrText, 4, 2);
        $barcodeDataUri = $ewbNo !== '' ? \App\Libraries\QrCodeGenerator::toCode128DataUri($ewbNo, 38, 2) : '';

        return [
            'ewayBill'            => $ewayBill,
            'ewbNo'               => $ewbNo,
            'ewbDateFormatted'    => $ewbDateFormatted,
            'ewbStatusFormatted'  => $ewbStatusFormatted,
            'validFromFormatted'  => $validFromFormatted,
            'validUntilFormatted' => $validUntilFormatted,
            'supplierDisplay'     => $supplierDisplay,
            'dispatchDisplay'     => $dispatchDisplay,
            'recipientDisplay'    => $recipientDisplay,
            'deliveryDisplay'     => $deliveryDisplay,
            'docDateFormatted'    => $docDateFormatted,
            'hsnDisplay'          => $hsnDisplay,
            'reasonDisplay'       => $reasonDisplay,
            'transporterDisplay'  => $transporterDisplay,
            'partBVehicleDoc'     => $partBVehicleDoc,
            'qrDataUri'           => $qrDataUri,
            'barcodeDataUri'      => $barcodeDataUri,
            'auto_print'          => false,
        ];
    }

    /**
     * Extend e-Way Bill Validity
     */
    public function extendValidity($id)
    {
        return redirect()->back()->with('error', 'E-Way Bill API integration has been removed.');
    }

    /**
     * Pull e-Way Bill (Part-A & Part-B) from Zoho Books
     */
    public function pullFromZoho($id)
    {
        $ewayBill = $this->ewayModel->find($id);
        if (!$ewayBill) {
            return redirect()->back()->with('error', 'e-Way Bill record not found.');
        }

        if (($ewayBill['document_type'] ?? '') !== 'invoice' || empty($ewayBill['document_id'])) {
            return redirect()->back()->with('error', 'Pull from Zoho is only supported for Invoice e-Way Bills.');
        }

        try {
            $syncService = new \App\Services\Zoho\Modules\InvoiceSyncService();
            $res = $syncService->pullEwayBillForInvoice((int) $ewayBill['document_id']);
            if (!empty($res['success'])) {
                return redirect()->back()->with('success', $res['message'] ?? 'e-Way Bill pulled from Zoho Books.');
            }
            return redirect()->back()->with('error', $res['message'] ?? 'Failed to pull e-Way Bill from Zoho Books.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Zoho Pull Error: ' . $e->getMessage());
        }
    }

    /**
     * Sync Status
     */
    public function sync($id)
    {
        return $this->pullFromZoho($id);
    }
}

