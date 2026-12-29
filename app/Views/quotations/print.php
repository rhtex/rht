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

$printItems = [];
foreach (($q['items'] ?? []) as $it) {
    $printItems[] = [
        'name'        => $it['product_name'] ?? ($it['description'] ?? ''),
        'description' => $it['description'] ?? ($it['product_name'] ?? ''),
        'meters'      => !empty($it['unit']) ? $it['unit'] : '6.20',
        'unit'        => !empty($it['unit']) ? $it['unit'] : '6.20',
        'hsn_code'    => $it['hsn_code'] ?? ($it['product_hsn'] ?? '5208'),
        'quantity'    => $it['quantity'] ?? 0,
        'rate'        => $it['rate'] ?? 0,
        'amount'      => $it['amount'] ?? 0,
    ];
}

$discountAmount = (($q['discount_type'] ?? '') === 'Percentage')
    ? ((float) ($q['subtotal'] ?? 0) * (float) ($q['discount_amount'] ?? 0) / 100)
    : (float) ($q['discount_amount'] ?? 0);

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
    'is_inter_state'        => $q['is_inter_state'] ?? null,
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

    'subtotal'              => $q['subtotal'] ?? 0,
    'discount_amount'       => $discountAmount,
    'taxable_value'         => max(0, (float) ($q['subtotal'] ?? 0) - $discountAmount),
    'cgst_amount'           => $q['cgst_amount'] ?? 0,
    'sgst_amount'           => $q['sgst_amount'] ?? 0,
    'igst_amount'           => $q['igst_amount'] ?? 0,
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
