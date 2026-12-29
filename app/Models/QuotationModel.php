<?php

namespace App\Models;

use CodeIgniter\Model;

class QuotationModel extends Model
{
    protected $table = 'quotations';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'customer_id',
        'agent_id',
        'agent_commission_percent',
        'agent_commission_amount',
        'agent_commission_status',
        'agent_commission_paid_at',
        'quotation_number',
        'quotation_date',
        'expiry_date',
        'reference_number',
        'transport_name',
        'waybill_number',
        'waybill_date',
        'bales_count',
        'waybill_image',
        'delivery_status',
        'delivered_date',
        'status',
        'converted_to_so_id',
        'converted_to_invoice_id',
        'is_inter_state',
        'subtotal',
        'discount_amount',
        'discount_type',
        'shipping_charge',
        'roundoff_amount',
        'adjustment_label',
        'adjustment_amount',
        'tax_amount',
        'total_amount',
        'notes',
        'terms',
        'created_by',
        'updated_by'
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'customer_id' => 'required|integer',
        'quotation_date' => 'required|valid_date',
    ];

    public function getQuotationsWithCustomer($filters = [])
    {
        $builder = $this->select('quotations.*, customers.name as customer_name, addresses.city, sales_orders.id as linked_so_id, sales_orders.sales_order_number as converted_so_number, invoices.id as linked_invoice_id, invoices.invoice_number as converted_invoice_number')
            ->join('customers', 'customers.id = quotations.customer_id', 'left')
            ->join('addresses', 'addresses.owner_id = customers.id AND addresses.owner_type = "customer" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left')
            ->join('sales_orders', 'sales_orders.id = quotations.converted_to_so_id OR (quotations.converted_to_so_id IS NULL AND sales_orders.quotation_id = quotations.id)', 'left')
            ->join('invoices', 'invoices.id = quotations.converted_to_invoice_id', 'left');

        if (!empty($filters['quotation_number'])) {
            $builder->like('quotations.quotation_number', $filters['quotation_number']);
        }

        if (!empty($filters['customer_id'])) {
            $builder->where('quotations.customer_id', $filters['customer_id']);
        }

        if (($filters['status'] ?? '') === 'active_or_recent') {
            $oneMonthAgo = date('Y-m-d', strtotime('-1 month'));
            $builder->groupStart()
                ->whereIn('quotations.status', ['Sent', 'Samples Sent to Customer', 'Accepted'])
                ->orWhere('quotations.quotation_date >=', $oneMonthAgo)
            ->groupEnd();
        } elseif (!empty($filters['status'])) {
            $builder->where('quotations.status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('quotations.quotation_date >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('quotations.quotation_date <=', $filters['date_to']);
        }

        $builder->orderBy('quotations.quotation_date', 'DESC')->orderBy('quotations.id', 'DESC');

        if (isset($filters['limit'])) {
            $limit = (int) $filters['limit'];
            $offset = (int) ($filters['offset'] ?? 0);
            return $builder->findAll($limit, $offset);
        }

        return $builder->findAll();
    }

    public function getQuotationById($id)
    {
        $quotation = $this->select('quotations.*, customers.name as customer_name, customers.gstin as customer_gstin, customers.email as customer_email, customers.credit_period_days as customer_credit_period_days, customers.phone as customer_phone, customers.whatsapp_number as customer_whatsapp, agents.agent_name, states.name as customer_state, states.id as customer_state_id, states.gst_state_code as customer_state_gst_code, addresses.address_line1 as customer_address1, addresses.address_line2 as customer_address2, addresses.city as customer_city, addresses.pincode as customer_pincode, ship_addr.address_line1 as shipping_address_1, ship_addr.address_line2 as shipping_address_2, ship_addr.city as shipping_city, ship_addr.pincode as shipping_pincode, ship_states.name as shipping_state, sales_orders.id as linked_so_id, sales_orders.sales_order_number as converted_so_number, invoices.id as linked_invoice_id, invoices.invoice_number as converted_invoice_number')
            ->join('customers', 'customers.id = quotations.customer_id', 'left')
            ->join('agents', 'agents.id = quotations.agent_id', 'left')
            ->join('addresses', 'addresses.owner_id = customers.id AND addresses.owner_type = "customer" AND addresses.address_type = "billing" AND addresses.is_active = 1', 'left')
            ->join('states', 'states.id = addresses.state_id', 'left')
            ->join('addresses as ship_addr', 'ship_addr.owner_id = customers.id AND ship_addr.owner_type = "customer" AND ship_addr.address_type = "shipping" AND ship_addr.is_active = 1', 'left')
            ->join('states as ship_states', 'ship_states.id = ship_addr.state_id', 'left')
            ->join('sales_orders', 'sales_orders.id = quotations.converted_to_so_id OR (quotations.converted_to_so_id IS NULL AND sales_orders.quotation_id = quotations.id)', 'left')
            ->join('invoices', 'invoices.id = quotations.converted_to_invoice_id', 'left')
            ->find($id);

        if ($quotation) {
            $itemModel = new \App\Models\QuotationItemModel();
            $quotation['items'] = $itemModel->getItemsByQuotation($id);
        }

        return $quotation;
    }

    public function markConverted($id, $status = 'Accepted')
    {
        return $this->update($id, ['status' => $status]);
    }

    public function markConvertedToSo($id, $soId)
    {
        $ok = $this->update($id, [
            'status'             => 'Accepted',
            'converted_to_so_id' => $soId,
        ]);
        if ($ok) {
            $this->syncStatusToZohoSafe((int) $id, 'Accepted');
        }
        return $ok;
    }

    public function markConvertedToInvoice($id, $invoiceId)
    {
        $ok = $this->update($id, [
            'status'                  => 'Invoiced',
            'converted_to_invoice_id' => $invoiceId,
        ]);
        if ($ok) {
            $this->syncStatusToZohoSafe((int) $id, 'Accepted');
        }
        return $ok;
    }

    protected function syncStatusToZohoSafe(int $quotationId, string $status): void
    {
        try {
            $zohoSettings = new \App\Models\Zoho\ZohoSettingModel();
            $cfg = $zohoSettings->getConfig(false);
            if (!empty($cfg['organization_id'])) {
                (new \App\Services\Zoho\Modules\EstimateSyncService())->syncStatusInZoho($quotationId, $status);
            }
        } catch (\Throwable $e) {
            log_message('error', 'QuotationModel::syncStatusToZohoSafe error: ' . $e->getMessage());
        }
    }

    public function generateQuotationNumber()
    {
        $prefix = 'QTN-' . date('Ym') . '-';
        $last = $this->like('quotation_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        if ($last) {
            $lastNumber = (int) substr($last['quotation_number'], -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Auto-add parcel tracking columns on quotations table (shared-hosting safe, no CLI migrate needed).
     */
    public static function ensureTrackingColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('quotations')) {
                return;
            }
            if (!$db->fieldExists('waybill_date', 'quotations')) {
                $db->query("ALTER TABLE `quotations` ADD COLUMN `waybill_date` DATE NULL DEFAULT NULL AFTER `waybill_number`");
            }
            if (!$db->fieldExists('bales_count', 'quotations')) {
                $db->query("ALTER TABLE `quotations` ADD COLUMN `bales_count` INT NULL DEFAULT NULL AFTER `waybill_date`");
            }
            if (!$db->fieldExists('waybill_image', 'quotations')) {
                $db->query("ALTER TABLE `quotations` ADD COLUMN `waybill_image` VARCHAR(255) NULL DEFAULT NULL AFTER `bales_count`");
            }
            if (!$db->fieldExists('delivery_status', 'quotations')) {
                $db->query("ALTER TABLE `quotations` ADD COLUMN `delivery_status` VARCHAR(30) NOT NULL DEFAULT 'Pending' AFTER `waybill_image`");
            }
            if (!$db->fieldExists('delivered_date', 'quotations')) {
                $db->query("ALTER TABLE `quotations` ADD COLUMN `delivered_date` DATE NULL DEFAULT NULL AFTER `delivery_status`");
            }
            // Migrate any legacy "Sent to Customer" rows to "Samples Sent to Customer"
            $db->table('quotations')
                ->where('status', 'Sent to Customer')
                ->update(['status' => 'Samples Sent to Customer']);
        } catch (\Throwable $e) {
            log_message('error', 'QuotationModel::ensureTrackingColumns error: ' . $e->getMessage());
        }
    }
}
