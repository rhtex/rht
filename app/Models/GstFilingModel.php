<?php

namespace App\Models;

use CodeIgniter\Model;

class GstFilingModel extends Model
{
    protected $table            = 'gst_filings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'return_type', 'financial_year', 'tax_period', 'gstin',
        'status', 'due_date', 'filed_date', 'arn',
        'est_output_tax', 'est_itc', 'est_net_payable',
        'out_taxable', 'out_igst', 'out_cgst', 'out_sgst', 'out_cess',
        'itc_igst', 'itc_cgst', 'itc_sgst', 'itc_cess', 'itc_reversed',
        'paid_igst', 'paid_cgst', 'paid_sgst', 'paid_cess',
        'interest', 'late_fee', 'penalty', 'payment_date', 'challan_no',
        'itc_carry_forward', 'refund_claimed', 'notes', 'created_by',
    ];

    public const RETURN_TYPES = [
        'GSTR-1'  => 'GSTR-1 (Outward supplies)',
        'GSTR-3B' => 'GSTR-3B (Summary & payment)',
        'GSTR-2B' => 'GSTR-2B (ITC reconciliation)',
        'CMP-08'  => 'CMP-08 (Composition)',
        'GSTR-9'  => 'GSTR-9 (Annual return)',
        'GSTR-9C' => 'GSTR-9C (Reconciliation)',
        'OTHER'   => 'Other',
    ];

    public const STATUSES = ['Pending', 'Prepared', 'Filed', 'Late Filed', 'Nil Return'];

    public const MONEY_FIELDS = [
        'est_output_tax', 'est_itc', 'est_net_payable',
        'out_taxable', 'out_igst', 'out_cgst', 'out_sgst', 'out_cess',
        'itc_igst', 'itc_cgst', 'itc_sgst', 'itc_cess', 'itc_reversed',
        'paid_igst', 'paid_cgst', 'paid_sgst', 'paid_cess',
        'interest', 'late_fee', 'penalty', 'itc_carry_forward', 'refund_claimed',
    ];

    /** Filed output tax (IGST + CGST + SGST + Cess). */
    public static function outputTax(array $r): float
    {
        return (float) $r['out_igst'] + (float) $r['out_cgst'] + (float) $r['out_sgst'] + (float) $r['out_cess'];
    }

    /** Filed ITC claimed net of reversals. */
    public static function netItc(array $r): float
    {
        return (float) $r['itc_igst'] + (float) $r['itc_cgst'] + (float) $r['itc_sgst'] + (float) $r['itc_cess'] - (float) $r['itc_reversed'];
    }

    /** Net tax payable in cash as per filed figures (output - net ITC). */
    public static function netPayable(array $r): float
    {
        return self::outputTax($r) - self::netItc($r);
    }

    /** Cash actually paid to the government (tax only). */
    public static function cashPaid(array $r): float
    {
        return (float) $r['paid_igst'] + (float) $r['paid_cgst'] + (float) $r['paid_sgst'] + (float) $r['paid_cess'];
    }

    /** Interest + late fee + penalty. */
    public static function extraCharges(array $r): float
    {
        return (float) $r['interest'] + (float) $r['late_fee'] + (float) $r['penalty'];
    }
}
