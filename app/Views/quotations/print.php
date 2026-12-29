<?php
$q = $quotation ?? [];

$paymentTerms = '';
if (!empty($q['quotation_date']) && !empty($q['expiry_date'])) {
    $diffDays = (int) round((strtotime($q['expiry_date']) - strtotime($q['quotation_date'])) / (60 * 60 * 24));
    if ($diffDays > 0) {
        $paymentTerms = 'Valid ' . $diffDays . ' Days';
    }
}
if (empty($paymentTerms) && !empty($q['customer_credit_period_days'])) {
    $paymentTerms = 'Net ' . (int) $q['customer_credit_period_days'];
}

$subtotal = (float) ($q['subtotal'] ?? 0);
$discountAmount = (($q['discount_type'] ?? '') === 'Percentage')
    ? ($subtotal * (float) ($q['discount_amount'] ?? 0) / 100)
    : (float) ($q['discount_amount'] ?? 0);
$taxableValue = max(0, $subtotal - $discountAmount);
$isInterState = !empty($q['is_inter_state']);

$calcCgst = 0.0;
$calcSgst = 0.0;
$calcIgst = 0.0;
$taxRatesFound = [];

$printItems = [];
foreach (($q['items'] ?? []) as $it) {
    $qty = (float) ($it['quantity'] ?? 0);
    $rate = (float) ($it['rate'] ?? 0);
    $lineAmt = $qty * $rate;
    $lineDisc = ($subtotal > 0) ? ($lineAmt / $subtotal * $discountAmount) : 0.0;
    $lineTaxable = max(0, $lineAmt - $lineDisc);
    $taxPct = (float) ($it['tax_percentage'] ?? 0);
    if ($taxPct > 0) {
        $taxRatesFound[(string) $taxPct] = $taxPct;
    }

    $itemCgstRate = $isInterState ? 0.0 : ($taxPct / 2);
    $itemSgstRate = $isInterState ? 0.0 : ($taxPct / 2);
    $itemIgstRate = $isInterState ? $taxPct : 0.0;

    $itemCgstAmt = $lineTaxable * $itemCgstRate / 100;
    $itemSgstAmt = $lineTaxable * $itemSgstRate / 100;
    $itemIgstAmt = $lineTaxable * $itemIgstRate / 100;

    $calcCgst += $itemCgstAmt;
    $calcSgst += $itemSgstAmt;
    $calcIgst += $itemIgstAmt;

    $printItems[] = [
        'name'           => $it['product_name'] ?? ($it['description'] ?? ''),
        'description'    => $it['description'] ?? ($it['product_name'] ?? ''),
        'meters'         => !empty($it['unit']) ? $it['unit'] : '6.20',
        'unit'           => !empty($it['unit']) ? $it['unit'] : '6.20',
        'hsn_code'       => $it['hsn_code'] ?? ($it['product_hsn'] ?? '5208'),
        'quantity'       => $qty,
        'rate'           => $rate,
        'taxable'        => $lineTaxable,
        'tax_percentage' => $taxPct,
        'cgst_rate'      => $itemCgstRate,
        'sgst_rate'      => $itemSgstRate,
        'igst_rate'      => $itemIgstRate,
        'cgst_amount'    => $itemCgstAmt,
        'sgst_amount'    => $itemSgstAmt,
        'igst_amount'    => $itemIgstAmt,
        'amount'         => $it['amount'] ?? $lineAmt,
    ];
}

$totalTaxStored = (float) ($q['tax_amount'] ?? 0);
if ($isInterState) {
    $igstAmt = isset($q['igst_amount']) && (float) $q['igst_amount'] > 0
        ? (float) $q['igst_amount']
        : ($totalTaxStored > 0 ? $totalTaxStored : round($calcIgst, 2));
    $cgstAmt = 0.0;
    $sgstAmt = 0.0;
} else {
    $cgstAmt = isset($q['cgst_amount']) && (float) $q['cgst_amount'] > 0
        ? (float) $q['cgst_amount']
        : ($totalTaxStored > 0 ? round($totalTaxStored / 2, 2) : round($calcCgst, 2));
    $sgstAmt = isset($q['sgst_amount']) && (float) $q['sgst_amount'] > 0
        ? (float) $q['sgst_amount']
        : ($totalTaxStored > 0 ? round($totalTaxStored - $cgstAmt, 2) : round($calcSgst, 2));
    $igstAmt = 0.0;
}

$dominantRate = count($taxRatesFound) === 1 ? (float) reset($taxRatesFound) : 5.0;
$cgstRateLabel = $isInterState ? null : ($dominantRate / 2);
$sgstRateLabel = $isInterState ? null : ($dominantRate / 2);
$igstRateLabel = $isInterState ? $dominantRate : null;

$printData = [
    'document_type'         => 'quotation',
    'document_title'        => 'ESTIMATE / QUOTATION',
    'document_number_label' => 'Quotation#',
    'document_number'       => $q['quotation_number'] ?? '',
    'date_label'            => 'Date',
    'document_date'         => $q['quotation_date'] ?? date('Y-m-d'),
    'due_date_label'        => 'Valid Until',
    'due_date'              => $q['expiry_date'] ?? ($q['valid_until'] ?? null),
    'payment_terms'         => $paymentTerms,
    'transport_name'        => $q['transport_name'] ?? null,
    'waybill_number'        => $q['waybill_number'] ?? null,
    'reference_number'      => $q['reference_number'] ?? null,
    'is_inter_state'        => $isInterState,
    'billing_email'         => $q['customer_email'] ?? null,
    'billing_state_code'    => $q['customer_state_gst_code'] ?? null,

    // Customer Billing & Shipping (matching Invoice print)
    'bill_to_heading'       => 'Bill To :',
    'billing_name'          => $q['customer_name'] ?? '',
    'billing_gstin'         => $q['customer_gstin'] ?? '',
    'billing_address'       => implode(",\n", array_filter([$q['customer_address1'] ?? '', $q['customer_address2'] ?? ''])),
    'billing_city'          => $q['customer_city'] ?? '',
    'billing_pincode'       => $q['customer_pincode'] ?? '',
    'billing_state'         => $q['customer_state'] ?? '',
    'billing_phone'         => implode(', ', array_filter([$q['customer_phone'] ?? '', $q['customer_whatsapp'] ?? ''])),

    'ship_to_heading'       => 'Ship To :',
    'shipping_name'         => $q['customer_name'] ?? '',
    'shipping_gstin'        => $q['customer_gstin'] ?? '',
    'shipping_address'      => implode(",\n", array_filter([
        $q['shipping_address_1'] ?? ($q['customer_address1'] ?? ''),
        $q['shipping_address_2'] ?? ($q['customer_address2'] ?? ''),
    ])),
    'shipping_city'         => $q['shipping_city'] ?? ($q['customer_city'] ?? ''),
    'shipping_pincode'      => $q['shipping_pincode'] ?? ($q['customer_pincode'] ?? ''),
    'shipping_state'        => $q['shipping_state'] ?? ($q['customer_state'] ?? ''),
    'shipping_phone'        => implode(', ', array_filter([$q['customer_phone'] ?? '', $q['customer_whatsapp'] ?? ''])),

    'place_of_supply'       => !empty($q['customer_state'])
        ? $q['customer_state'] . (!empty($q['customer_state_gst_code']) ? ' (' . $q['customer_state_gst_code'] . ')' : '')
        : '',

    'items'                 => $printItems,

    'subtotal'              => $subtotal,
    'discount_amount'       => $discountAmount,
    'taxable_value'         => $taxableValue,
    'cgst_amount'           => $cgstAmt,
    'sgst_amount'           => $sgstAmt,
    'igst_amount'           => $igstAmt,
    'cgst_rate'             => $cgstRateLabel,
    'sgst_rate'             => $sgstRateLabel,
    'igst_rate'             => $igstRateLabel,
    'shipping_charge'       => $q['shipping_charge'] ?? 0,
    'roundoff_amount'       => $q['roundoff_amount'] ?? 0,
    'adjustment_label'      => $q['adjustment_label'] ?? 'Adjustment',
    'adjustment_amount'     => $q['adjustment_amount'] ?? 0,
    'total_amount'          => $q['total_amount'] ?? 0,

    'notes'                 => $q['notes'] ?? '',
    'terms'                 => $q['terms'] ?? '',
    'copy_label'            => $copy_label ?? '',
    'auto_print'            => $auto_print ?? true,
];

echo view('common/print/standard_document', $printData);
