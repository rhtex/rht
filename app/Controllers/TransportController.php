<?php

namespace App\Controllers;

use App\Models\TransportModel;
use App\Models\CountryModel;
use App\Models\StateModel;

class TransportController extends BaseController
{
    protected $transportModel;
    protected $countryModel;
    protected $stateModel;

    public function __construct()
    {
        TransportModel::ensureTrackingColumns();
        $this->transportModel = new TransportModel();
        $this->countryModel = new CountryModel();
        $this->stateModel = new StateModel();
    }

    public function index()
    {
        $filters = [
            'search' => $this->request->getGet('search'),
        ];

        $data['transports'] = $this->transportModel->getTransportsWithFilters($filters);
        $data['title'] = 'Transports';
        $data['filters'] = $filters;

        $stats = [
            'total'   => count($data['transports']),
            'parcel'  => 0,
            'courier' => 0,
        ];
        foreach ($data['transports'] as $tr) {
            $type = $tr['transport_type'] ?? 'Parcel Service';
            if ($type === 'Courier Service') {
                $stats['courier']++;
            } else {
                $stats['parcel']++;
            }
        }
        $data['stats'] = $stats;

        return view('transports/index', $data);
    }

    public function view($id)
    {
        $data['transport'] = $this->transportModel->find($id);

        if (!$data['transport']) {
            return redirect()->to('transports')->with('error', 'Transport not found.');
        }

        if ($data['transport']['state_id']) {
            $data['state'] = $this->stateModel->find($data['transport']['state_id']);
        }

        if ($data['transport']['country_id']) {
            $data['country'] = $this->countryModel->find($data['transport']['country_id']);
        }

        // Get invoices using this transport
        $invoiceModel = new \App\Models\InvoiceModel();
        // Since invoice model stores transport_name as string
        $transportName = $data['transport']['transport_name'];
        
        $data['invoices'] = $invoiceModel->select('invoices.*, customers.name as customer_name')
            ->join('customers', 'customers.id = invoices.customer_id', 'left')
            ->where('transport_name', $transportName)
            ->orderBy('invoice_date', 'DESC')
            ->findAll();

        // Get return shipments using this transport
        $returnShipmentModel = new \App\Models\ReturnShipmentModel();
        
        $data['return_shipments'] = $returnShipmentModel->select('return_shipments.*, vendors.name as vendor_name')
            ->join('vendors', 'vendors.id = return_shipments.vendor_id', 'left')
            ->where('transport_name', $transportName)
            ->orderBy('return_date', 'DESC')
            ->findAll();

        $data['title'] = $data['transport']['transport_name'];
        return view('transports/view', $data);
    }

    public function create()
    {
        $countries = $this->countryModel->findAll();
        usort($countries, function($a, $b) {
            if ($a['name'] == 'India') return -1;
            if ($b['name'] == 'India') return 1;
            return strcmp($a['name'], $b['name']);
        });
        $data['countries'] = $countries;

        $india = array_values(array_filter($countries, function($c) { return $c['name'] == 'India'; }))[0] ?? null;
        $data['default_country_id'] = $india ? $india['id'] : null;
        $data['states'] = $india ? $this->stateModel->where('country_id', $india['id'])->where('status', 'active')->orderBy('name', 'ASC')->findAll() : [];

        $data['title'] = 'Add New Transport';
        return view('transports/form', $data);
    }

    protected function extractTrackingData(): array
    {
        $trackingUrl = trim((string) $this->request->getPost('tracking_url'));
        $keys        = (array) ($this->request->getPost('tracking_param_key') ?? []);
        $values      = (array) ($this->request->getPost('tracking_param_val') ?? []);

        $params = [];
        foreach ($keys as $i => $k) {
            $k = trim((string) $k);
            $v = trim((string) ($values[$i] ?? ''));
            if ($k !== '') {
                $params[] = ['key' => $k, 'value' => $v];
            }
        }

        return [
            'tracking_url'          => $trackingUrl !== '' ? $trackingUrl : null,
            'tracking_query_params' => !empty($params) ? json_encode($params) : null,
        ];
    }

    public function store()
    {
        if (!$this->validate($this->transportModel->getValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = array_merge($this->request->getPost(), $this->extractTrackingData());
        $this->transportModel->save($data);
        return redirect()->to('transports')->with('success', 'Transport created successfully.');
    }

    public function edit($id)
    {
        $data['transport'] = $this->transportModel->find($id);
        if (!$data['transport']) {
            return redirect()->to('transports')->with('error', 'Transport not found.');
        }

        $countries = $this->countryModel->findAll();
        usort($countries, function($a, $b) {
            if ($a['name'] == 'India') return -1;
            if ($b['name'] == 'India') return 1;
            return strcmp($a['name'], $b['name']);
        });
        $data['countries'] = $countries;

        $selectedCountryId = $data['transport']['country_id'];
        $data['states'] = $selectedCountryId ? $this->stateModel->where('country_id', $selectedCountryId)->where('status', 'active')->orderBy('name', 'ASC')->findAll() : [];

        $data['title'] = 'Edit Transport';
        return view('transports/form', $data);
    }

    public function update($id)
    {
        if (!$this->validate($this->transportModel->getValidationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = array_merge($this->request->getPost(), $this->extractTrackingData());
        $this->transportModel->update($id, $data);
        return redirect()->to('transports')->with('success', 'Transport updated successfully.');
    }

    public function delete($id)
    {
        $this->transportModel->delete($id);
        return redirect()->to('transports')->with('success', 'Transport deleted successfully.');
    }

    /**
     * Sync Transporter details from Zoho Books API
     */
    public function syncFromZoho()
    {
        try {
            $syncService = new \App\Services\Zoho\Modules\TransportSyncService();
            $result = $syncService->syncTransportersFromZoho();

            $msg = sprintf(
                'Zoho Transport sync completed! Found: %d, Created: %d, Updated: %d, Up to date: %d.',
                $result['total_found'],
                $result['created'],
                $result['updated'],
                $result['skipped']
            );

            if (!empty($result['errors'])) {
                $msg .= ' Some notices: ' . implode(', ', array_slice($result['errors'], 0, 3));
            }

            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $msg,
                    'data'    => $result,
                ]);
            }

            return redirect()->to('transports')->with('success', $msg);
        } catch (\Throwable $e) {
            log_message('error', 'TransportController::syncFromZoho failed: ' . $e->getMessage());

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Failed to sync transports: ' . $e->getMessage(),
                ]);
            }

            return redirect()->to('transports')->with('error', 'Failed to fetch transports from Zoho: ' . $e->getMessage());
        }
    }
}
