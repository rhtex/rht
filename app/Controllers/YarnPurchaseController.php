<?php

namespace App\Controllers;

use App\Models\YarnPurchaseModel;
use App\Models\YarnStockMovementModel;

class YarnPurchaseController extends BaseController
{
    protected $purchaseModel;
    protected $movementModel;

    public function __construct()
    {
        $this->purchaseModel = new YarnPurchaseModel();
        $this->movementModel = new YarnStockMovementModel();
        $this->ensureYarnTypeColumns();
    }

    protected function ensureYarnTypeColumns(): void
    {
        $db = \Config\Database::connect();
        if ($db->tableExists('production_yarn_purchases')) {
            if (!$db->fieldExists('yarn_type', 'production_yarn_purchases')) {
                $db->query("ALTER TABLE `production_yarn_purchases` ADD COLUMN `yarn_type` VARCHAR(20) NOT NULL DEFAULT 'Raw' AFTER `material_type`");
            }
            if (!$db->fieldExists('color', 'production_yarn_purchases')) {
                $db->query("ALTER TABLE `production_yarn_purchases` ADD COLUMN `color` VARCHAR(100) NULL DEFAULT 'Raw' AFTER `yarn_type`");
            }
            if (!$db->fieldExists('dyeing_factory_name', 'production_yarn_purchases')) {
                $db->query("ALTER TABLE `production_yarn_purchases` ADD COLUMN `dyeing_factory_name` VARCHAR(150) NULL DEFAULT NULL AFTER `color`");
            }
        }
    }

    protected function getActiveColors(): array
    {
        $colorModel = new \App\Models\ColorModel();
        return $colorModel->where('status', 'Active')->orderBy('name', 'ASC')->findAll();
    }

    protected function getSuppliers(): array
    {
        $vendorModel = new \App\Models\VendorModel();
        return $vendorModel->orderBy('name', 'ASC')->findAll();
    }

    protected function getActiveSpinningMills(): array
    {
        \App\Models\SpinningMillModel::ensureTableExists();
        $millModel = new \App\Models\SpinningMillModel();
        return $millModel->where('status', 'Active')->orderBy('name', 'ASC')->findAll();
    }

    protected function getDyeingFactoryOptions(array $suppliers, array $mills): array
    {
        $db = \Config\Database::connect();
        $jobWorkVendors = [];
        if ($db->tableExists('production_vendors')) {
            $rows = $db->table('production_vendors')
                ->select('name')
                ->where('name IS NOT NULL', null, false)
                ->where('name !=', '')
                ->orderBy('name', 'ASC')
                ->get()
                ->getResultArray();
            $jobWorkVendors = array_values(array_unique(array_column($rows, 'name')));
        }

        $supplierNames = array_values(array_unique(array_filter(array_column($suppliers, 'name'))));
        $millNames     = array_values(array_unique(array_filter(array_column($mills, 'name'))));

        return [
            'Job Work Vendors' => $jobWorkVendors,
            'Suppliers'        => $supplierNames,
            'Spinning Mills'   => $millNames,
        ];
    }

    protected function generateNextInvoiceNumber(): string
    {
        $prefix = 'YP-' . date('Y') . '-';
        $last = $this->purchaseModel
            ->like('invoice_number', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->first();

        $nextNum = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last['invoice_number'], $m)) {
            $nextNum = ((int) $m[1]) + 1;
        } else {
            $maxRow = $this->purchaseModel->selectMax('id')->first();
            $nextNum = ((int) ($maxRow['id'] ?? 0)) + 1;
        }

        $candidate = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        while ($this->purchaseModel->where('invoice_number', $candidate)->countAllResults() > 0) {
            $nextNum++;
            $candidate = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    public function index()
    {
        $colorModel = new \App\Models\ColorModel();
        $colorPaletteMap = [];
        foreach ($colorModel->findAll() as $cl) {
            if (!empty($cl['name']) && !empty($cl['color_palette'])) {
                $colorPaletteMap[strtolower(trim((string) $cl['name']))] = (string) $cl['color_palette'];
            }
        }
        $data['purchases']       = $this->purchaseModel->orderBy('purchase_date', 'DESC')->findAll();
        $data['colorPaletteMap'] = $colorPaletteMap;
        $data['title']           = 'Yarn Purchases';
        return view('production/yarn_purchases/index', $data);
    }

    public function view($id)
    {
        $data['purchase'] = $this->purchaseModel->find($id);
        if (!$data['purchase']) {
            return redirect()->to('production/yarn-purchases')->with('error', 'Purchase record not found.');
        }
        $colorPalette = '';
        $clrName = trim((string) ($data['purchase']['color'] ?? ''));
        if ($clrName !== '' && strtolower($clrName) !== 'raw') {
            $colorModel   = new \App\Models\ColorModel();
            $colorRow     = $colorModel->where('name', $clrName)->first();
            $colorPalette = (string) ($colorRow['color_palette'] ?? '');
        }
        $data['colorPalette'] = $colorPalette;
        $data['title']        = 'Yarn Purchase Details';
        return view('production/yarn_purchases/view', $data);
    }

    public function supplierBills(int $vendorId)
    {
        $db = \Config\Database::connect();
        $bills = $db->table('bills')
            ->select('id, bill_number, bill_date, total_amount')
            ->where('vendor_id', $vendorId)
            ->where('bill_number IS NOT NULL', null, false)
            ->where('bill_number !=', '')
            ->orderBy('bill_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();

        return $this->response->setJSON($bills);
    }

    public function create()
    {
        $suppliers = $this->getSuppliers();
        $mills     = $this->getActiveSpinningMills();
        $data['title']           = 'Add Yarn Purchase';
        $data['colors']          = $this->getActiveColors();
        $data['suppliers']       = $suppliers;
        $data['mills']           = $mills;
        $data['dyeingFactories'] = $this->getDyeingFactoryOptions($suppliers, $mills);
        return view('production/yarn_purchases/form', $data);
    }

    public function store()
    {
        $data = $this->request->getPost();
        if (($data['supplier'] ?? '') === '__other__') {
            $data['supplier'] = trim((string) ($data['custom_supplier'] ?? ''));
        }
        if (($data['invoice_number'] ?? '') === '__other__') {
            $data['invoice_number'] = trim((string) ($data['custom_invoice_number'] ?? ''));
        }

        if (!$this->validateData($data, $this->purchaseModel->getValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $yarnType = ($data['yarn_type'] ?? 'Raw') === 'Dyed' ? 'Dyed' : 'Raw';
        $color    = $yarnType === 'Dyed' ? trim((string) ($data['color'] ?? '')) : 'Raw';
        if ($yarnType === 'Dyed' && $color === '') {
            return redirect()->back()->withInput()->with('errors', ['color' => 'Please select a color for Dyed Yarn.']);
        }
        $data['yarn_type']           = $yarnType;
        $data['color']               = $color;
        $data['dyeing_factory_name'] = $yarnType === 'Dyed' ? (trim((string) ($data['dyeing_factory_name'] ?? '')) ?: null) : null;
        $data['created_by']          = session('user_id');

        $db = \Config\Database::connect();
        $db->transStart();

        $this->purchaseModel->save($data);
        $purchaseId = $this->purchaseModel->getInsertID();

        // Calculate Landed Cost per Kg (Exclusive of Tax)
        $totalWeight = (float)$data['total_weight_kg'];
        $rate = (float)$data['rate_per_kg'];
        $transport = (float)($data['transport_charges'] ?? 0);
        $other = (float)($data['other_charges'] ?? 0);

        $baseCost = $totalWeight * $rate;
        $totalLandedCost = $baseCost + $transport + $other;
        $costPerKg = $totalWeight > 0 ? ($totalLandedCost / $totalWeight) : 0;

        // Register yarn stock increase in ledger
        $this->movementModel->save([
            'yarn_name'     => $data['material_type'],
            'yarn_count'    => $data['yarn_count'],
            'yarn_type'     => $yarnType,
            'color'         => $color,
            'brand_mill'    => $data['mill_name'],
            'lot_number'    => $data['lot_number'] ?? null,
            'csp'           => $data['csp'] ?? null,
            'warp_weft'     => $data['warp_weft'],
            'quantity_kg'   => $totalWeight,
            'quantity_cones'=> (int)($data['number_cones'] ?? 0),
            'cost_per_kg'   => $costPerKg,
            'warehouse'     => $data['warehouse_location'] ?? 'Main Warehouse',
            'movement_type' => 'Purchase',
            'reference_id'  => $purchaseId,
            'remarks'       => 'Yarn purchase. Supplier: ' . $data['supplier'] . ', Invoice: ' . $data['invoice_number'],
            'created_by'    => session('user_id'),
            'created_at'    => date('Y-m-d H:i:s')
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to save purchase.');
        }

        return redirect()->to('production/yarn-purchases')->with('success', 'Yarn purchase saved successfully.');
    }

    public function edit($id)
    {
        $data['purchase'] = $this->purchaseModel->find($id);
        if (!$data['purchase']) {
            return redirect()->to('production/yarn-purchases')->with('error', 'Purchase record not found.');
        }
        $suppliers = $this->getSuppliers();
        $mills     = $this->getActiveSpinningMills();
        $data['title']           = 'Edit Yarn Purchase';
        $data['colors']          = $this->getActiveColors();
        $data['suppliers']       = $suppliers;
        $data['mills']           = $mills;
        $data['dyeingFactories'] = $this->getDyeingFactoryOptions($suppliers, $mills);
        return view('production/yarn_purchases/form', $data);
    }

    public function update($id)
    {
        $data = $this->request->getPost();
        if (($data['supplier'] ?? '') === '__other__') {
            $data['supplier'] = trim((string) ($data['custom_supplier'] ?? ''));
        }
        if (($data['invoice_number'] ?? '') === '__other__') {
            $data['invoice_number'] = trim((string) ($data['custom_invoice_number'] ?? ''));
        }

        if (!$this->validateData($data, $this->purchaseModel->getValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $yarnType = ($data['yarn_type'] ?? 'Raw') === 'Dyed' ? 'Dyed' : 'Raw';
        $color    = $yarnType === 'Dyed' ? trim((string) ($data['color'] ?? '')) : 'Raw';
        if ($yarnType === 'Dyed' && $color === '') {
            return redirect()->back()->withInput()->with('errors', ['color' => 'Please select a color for Dyed Yarn.']);
        }
        $data['yarn_type']           = $yarnType;
        $data['color']               = $color;
        $data['dyeing_factory_name'] = $yarnType === 'Dyed' ? (trim((string) ($data['dyeing_factory_name'] ?? '')) ?: null) : null;
        $data['updated_by']          = session('user_id');

        $db = \Config\Database::connect();
        $db->transStart();

        $this->purchaseModel->update($id, $data);

        // Calculate Landed Cost per Kg (Exclusive of Tax)
        $totalWeight = (float)$data['total_weight_kg'];
        $rate = (float)$data['rate_per_kg'];
        $transport = (float)($data['transport_charges'] ?? 0);
        $other = (float)($data['other_charges'] ?? 0);

        $baseCost = $totalWeight * $rate;
        $totalLandedCost = $baseCost + $transport + $other;
        $costPerKg = $totalWeight > 0 ? ($totalLandedCost / $totalWeight) : 0;

        // Delete previous movement and insert updated one
        $this->movementModel->where('movement_type', 'Purchase')
                            ->where('reference_id', $id)
                            ->delete();

        $this->movementModel->save([
            'yarn_name'     => $data['material_type'],
            'yarn_count'    => $data['yarn_count'],
            'yarn_type'     => $yarnType,
            'color'         => $color,
            'brand_mill'    => $data['mill_name'],
            'lot_number'    => $data['lot_number'] ?? null,
            'csp'           => $data['csp'] ?? null,
            'warp_weft'     => $data['warp_weft'],
            'quantity_kg'   => $totalWeight,
            'quantity_cones'=> (int)($data['number_cones'] ?? 0),
            'cost_per_kg'   => $costPerKg,
            'warehouse'     => $data['warehouse_location'] ?? 'Main Warehouse',
            'movement_type' => 'Purchase',
            'reference_id'  => $id,
            'remarks'       => 'Updated Yarn purchase. Supplier: ' . $data['supplier'] . ', Invoice: ' . $data['invoice_number'],
            'created_by'    => session('user_id'),
            'created_at'    => date('Y-m-d H:i:s')
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Failed to update purchase.');
        }

        return redirect()->to('production/yarn-purchases')->with('success', 'Yarn purchase updated successfully.');
    }

    public function delete($id)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        $this->purchaseModel->delete($id);
        $this->movementModel->where('movement_type', 'Purchase')
                            ->where('reference_id', $id)
                            ->delete();

        $db->transComplete();

        return redirect()->to('production/yarn-purchases')->with('success', 'Purchase record deleted successfully.');
    }
}
