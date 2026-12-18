<?php
$credit = $credit ?? [];
$vcPrintInter = !empty($credit['is_inter_state']) || (
    !empty($credit['vendor_state_id']) && (int) $credit['vendor_state_id'] !== (int) get_setting('company_state', 33)
);

$printItems = [];
$itemTaxRates = [];
if (!empty($credit['items'])) {
    foreach ($credit['items'] as $it) {
        $qty     = (float) ($it['quantity'] ?? 1);
        $rate    = (float) ($it['rate'] ?? ($it['amount'] ?? 0));
        $taxable = round($qty * $rate, 2);
        $taxPct  = (float) ($it['tax_percentage'] ?? 0);
        $taxAmt  = isset($it['tax_amount']) ? (float) $it['tax_amount'] : round($taxable * ($taxPct / 100), 2);
        if ($taxPct > 0) {
            $itemTaxRates[(string) ($taxPct + 0)] = true;
        }
        $cgstRate = $vcPrintInter ? 0.0 : ($taxPct / 2);
        $sgstRate = $vcPrintInter ? 0.0 : ($taxPct / 2);
        $igstRate = $vcPrintInter ? $taxPct : 0.0;
        $cgstAmt  = $vcPrintInter ? 0.0 : round($taxAmt / 2, 2);
        $sgstAmt  = $vcPrintInter ? 0.0 : round($taxAmt - $cgstAmt, 2);
        $igstAmt  = $vcPrintInter ? $taxAmt : 0.0;

        $printItems[] = [
            'name'           => $it['product_name'] ?: ($it['description'] ?? 'Vendor Debit Item'),
            'description'    => $it['description'] ?? '',
            'sku'            => $it['barcode'] ?? '-',
            'barcode'        => $it['barcode'] ?? '',
            'unit'           => !empty($it['unit']) ? $it['unit'] : '-',
            'meters'         => !empty($it['unit']) ? $it['unit'] : '-',
            'hsn_code'       => !empty($it['hsn_code']) ? $it['hsn_code'] : (!empty($it['product_hsn']) ? $it['product_hsn'] : '-'),
            'quantity'       => $qty,
            'rate'           => $rate,
            'taxable'        => $taxable,
            'tax_percentage' => $taxPct,
            'tax_amount'     => $taxAmt,
            'cgst_rate'      => $cgstRate,
            'sgst_rate'      => $sgstRate,
            'igst_rate'      => $igstRate,
            'cgst_amount'    => $cgstAmt,
            'sgst_amount'    => $sgstAmt,
            'igst_amount'    => $igstAmt,
            'amount'         => (float) ($it['amount'] ?? ($taxable + $taxAmt)),
        ];
    }
} else {
    $fallbackAmt = (float) ($credit['amount'] ?? 0);
    $printItems[] = [
        'name'           => !empty($credit['notes']) ? $credit['notes'] : 'Debit adjustment for purchase return / vendor balance',
        'description'    => !empty($credit['bill_number']) ? 'Against Bill# ' . $credit['bill_number'] : '',
        'sku'            => '-',
        'unit'           => '-',
        'meters'         => '-',
        'hsn_code'       => '-',
        'quantity'       => 1,
        'rate'           => $fallbackAmt,
        'taxable'        => $fallbackAmt,
        'tax_percentage' => 0,
        'tax_amount'     => 0,
        'cgst_rate'      => 0,
        'sgst_rate'      => 0,
        'igst_rate'      => 0,
        'cgst_amount'    => 0,
        'sgst_amount'    => 0,
        'igst_amount'    => 0,
        'amount'         => $fallbackAmt,
    ];
}
$uniformTaxPct = count($itemTaxRates) === 1 ? (float) array_key_first($itemTaxRates) : null;

$printData = [
    'document_type'         => 'debit_note',
    'document_title'        => 'DEBIT NOTE',
    'document_number_label' => 'Debit Note#',
    'document_number'       => $credit['reference_no'] ?? '',
    'date_label'            => 'Date',
    'document_date'         => $credit['credit_note_date'] ?? date('Y-m-d'),
    'reference_number'      => !empty($credit['bill_number']) ? 'Bill: ' . $credit['bill_number'] : null,
    
    // Vendor
    'bill_to_heading'       => 'Debit To (Vendor) :',
    'billing_name'          => $credit['vendor_name'] ?? '',
    'billing_gstin'         => $credit['vendor_gstin'] ?? '',
    'billing_address'       => implode(",\n", array_filter([$credit['vendor_address1'] ?? '', $credit['vendor_address2'] ?? ''])),
    'billing_city'          => $credit['vendor_city'] ?? '',
    'billing_pincode'       => $credit['vendor_pincode'] ?? '',
    'billing_state'         => $credit['vendor_state'] ?? '',
    'billing_phone'         => implode(', ', array_filter(array_unique([$credit['vendor_phone'] ?? '', $credit['vendor_whatsapp'] ?? '']))),
    'billing_email'         => $credit['vendor_email'] ?? '',

    'ship_to_heading'       => 'From :',
    'shipping_name'         => get_setting('company_print_name', get_setting('org_name', get_setting('app_name', 'RASI HANDLOOM TEXTILES'))),
    'shipping_gstin'        => get_setting('company_print_gstin', get_setting('company_gstin', '')),
    'shipping_address'      => get_setting('company_print_address', get_setting('company_address_1', '')),
    'shipping_city'         => get_setting('company_city', ''),
    'shipping_pincode'      => get_setting('company_pincode', ''),
    'shipping_state'        => 'Tamil Nadu (33)',
    'shipping_phone'        => get_setting('company_phone', ''),

    'place_of_supply'       => !empty($credit['vendor_state']) ? $credit['vendor_state'] : '',
    'is_inter_state'        => $vcPrintInter,
    'cgst_rate'             => (!$vcPrintInter && $uniformTaxPct !== null) ? ($uniformTaxPct / 2) : null,
    'sgst_rate'             => (!$vcPrintInter && $uniformTaxPct !== null) ? ($uniformTaxPct / 2) : null,
    'igst_rate'             => ($vcPrintInter && $uniformTaxPct !== null) ? $uniformTaxPct : null,
    
    'items'                 => $printItems,
    
    'subtotal'              => ($vcPrintSubtotal = (!empty($credit['subtotal']) && (float) $credit['subtotal'] > 0)
        ? (float) $credit['subtotal']
        : (!empty($credit['items'])
            ? round(array_reduce($credit['items'], fn($s, $i) => $s + ((float) ($i['quantity'] ?? 0) * (float) ($i['rate'] ?? 0)), 0.0), 2)
            : (float) ($credit['amount'] ?? 0))),
    'discount_amount'       => ($vcPrintDisc = (($credit['discount_type'] ?? 'Fixed') === 'Percentage') ? round($vcPrintSubtotal * ((float) ($credit['discount_amount'] ?? 0) / 100), 2) : (float) ($credit['discount_amount'] ?? 0)),
    'taxable_value'         => ($vcPrintTaxable = max(0, $vcPrintSubtotal - $vcPrintDisc)),
    'cgst_amount'           => ($vcPrintCgst = ((float) ($credit['cgst_amount'] ?? 0) > 0 || (float) ($credit['igst_amount'] ?? 0) > 0)
        ? (float) ($credit['cgst_amount'] ?? 0)
        : (!$vcPrintInter && !empty($credit['items']) ? round(array_reduce($credit['items'], fn($s, $i) => $s + (float) ($i['tax_amount'] ?? 0), 0.0) / 2, 2) : 0.0)),
    'sgst_amount'           => ($vcPrintSgst = ((float) ($credit['sgst_amount'] ?? 0) > 0 || (float) ($credit['igst_amount'] ?? 0) > 0)
        ? (float) ($credit['sgst_amount'] ?? 0)
        : (!$vcPrintInter && !empty($credit['items']) ? round(array_reduce($credit['items'], fn($s, $i) => $s + (float) ($i['tax_amount'] ?? 0), 0.0) - $vcPrintCgst, 2) : 0.0)),
    'igst_amount'           => ($vcPrintIgst = ((float) ($credit['igst_amount'] ?? 0) > 0)
        ? (float) ($credit['igst_amount'] ?? 0)
        : ($vcPrintInter && !empty($credit['items']) ? round(array_reduce($credit['items'], fn($s, $i) => $s + (float) ($i['tax_amount'] ?? 0), 0.0), 2) : 0.0)),
    'shipping_charge'       => ($vcPrintShip = (float) ($credit['shipping_charge'] ?? 0)),
    'adjustment_label'      => $credit['adjustment_label'] ?? 'Adjustment',
    'adjustment_amount'     => ($vcPrintAdj = (float) ($credit['adjustment_amount'] ?? 0)),
    'roundoff_amount'       => (abs((float) ($credit['roundoff_amount'] ?? 0)) > 0.001
        ? (float) $credit['roundoff_amount']
        : round((float) ($credit['amount'] ?? 0) - ($vcPrintTaxable + $vcPrintCgst + $vcPrintSgst + $vcPrintIgst + $vcPrintShip + $vcPrintAdj), 2)),
    'total_amount'          => (float) ($credit['amount'] ?? 0),

    'notes'                 => $credit['notes'] ?? 'Debit note recorded in books.',
    'auto_print'            => $auto_print ?? true,
];

echo view('common/print/standard_document', $printData);
