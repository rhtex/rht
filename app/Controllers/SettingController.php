<?php

namespace App\Controllers;

use App\Models\SettingModel;
use CodeIgniter\Controller;

class SettingController extends BaseController
{
    protected $settingModel;

    public function __construct()
    {
        $this->settingModel = new SettingModel();
    }

    public function index()
    {
        $settings = $this->settingModel->findAll();
        $settingMap = [];
        foreach ($settings as $s) {
            $settingMap[$s['setting_key']] = $s['setting_value'];
        }

        // Fetch Countries for the dropdown
        $countryModel = new \App\Models\CountryModel();
        $countries = $countryModel->orderBy('name', 'ASC')->findAll();

        // Fetch active Bank Accounts for print configuration
        $bankAccountModel = new \App\Models\BankAccountModel();
        $bankAccounts = $bankAccountModel->where('account_type', 'Bank')->where('status', 'active')->findAll();

        // Compute preview of next invoice number
        $invoiceModel = new \App\Models\InvoiceModel();
        $nextInvoicePreview = $invoiceModel->generateInvoiceNumber();

        return view('settings/index', [
            'settings'           => $settingMap,
            'countries'          => $countries,
            'bankAccounts'       => $bankAccounts,
            'nextInvoicePreview' => $nextInvoicePreview
        ]);
    }

    private const ALLOWED_KEYS = [
        'app_name',
        'org_name',
        'company_address_1',
        'company_address_2',
        'company_city',
        'company_country',
        'company_state',
        'company_pincode',
        'company_gstin',
        'company_gst_type',
        'company_email',
        'company_phone',
        'company_mobile',
        'company_whatsapp',
        'invoice_number_format',
        'invoice_prefix',
        'invoice_padding_digits',
        'invoice_next_number',
        'company_print_name',
        'company_print_gstin',
        'company_upi_id',
        'company_upi_name',
        'company_print_address',
        'company_print_phone',
        'company_print_email',
        'company_logo_url',
        'print_header_font',
        'print_font_size',
        'print_selected_bank_ids',
        'print_default_terms',
        'mail_protocol',
        'smtp_host',
        'smtp_port',
        'smtp_crypto',
        'smtp_user',
        'smtp_pass',
        'smtp_from_email',
        'smtp_from_name',
        'telegram_enabled',
        'telegram_bot_token',
    ];

    public function update()
    {
        $rawSettings = $this->request->getPost('settings');
        $settings = is_array($rawSettings) ? array_intersect_key($rawSettings, array_flip(self::ALLOWED_KEYS)) : [];

        // Handle logo file upload from local with strict image validation
        $logoFile = $this->request->getFile('company_logo_file');
        if ($logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$this->validate([
                'company_logo_file' => 'uploaded[company_logo_file]|is_image[company_logo_file]|mime_in[company_logo_file,image/png,image/jpeg,image/webp]|ext_in[company_logo_file,png,jpg,jpeg,webp]|max_size[company_logo_file,2048]',
            ])) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            if ($logoFile->isValid() && !$logoFile->hasMoved()) {
                $newName = 'logo_' . time() . '.' . strtolower($logoFile->getExtension());
                $uploadPath = FCPATH . 'uploads/company/';
                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }
                $logoFile->move($uploadPath, $newName);
                \App\Libraries\ImageCompressor::compress($uploadPath . $newName);
                $settings['company_logo_url'] = base_url('uploads/company/' . $newName);
            }
        }

        // Always sync Bank Account selection array (clears when all checkboxes are unchecked)
        $bankIds = $this->request->getPost('print_bank_accounts');
        $settings['print_selected_bank_ids'] = json_encode(
            is_array($bankIds) ? array_values(array_filter($bankIds)) : []
        );

        if (!empty($settings)) {
            foreach ($settings as $key => $value) {
                if (($key === 'smtp_pass' || $key === 'telegram_bot_token') && trim((string) $value) === '') {
                    continue;
                }
                $this->settingModel->updateSetting($key, $value);
            }
            return redirect()->to('settings')->with('success', 'Settings updated successfully.');
        }

        return redirect()->back()->with('error', 'Invalid settings data.');
    }

    /**
     * Sync recent /start users from Telegram getUpdates and return all stored subscribers + vendors.
     */
    public function telegramSubscribers()
    {
        $subModel = new \App\Models\TelegramSubscriberModel();
        $botToken = trim((string) get_setting('telegram_bot_token', ''));
        $refresh  = $this->request->getGet('refresh') !== '0';

        $result = $refresh
            ? $subModel->syncFromBot($botToken)
            : [
                'ok'          => true,
                'error'       => null,
                'synced'      => 0,
                'subscribers' => $subModel->getAllWithVendor(),
            ];

        $vendorModel = new \App\Models\VendorModel();
        $vendors = $vendorModel->select('id, name, telegram_chat_id')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();

        $customerModel = new \App\Models\CustomerModel();
        $customers = $customerModel->select('id, name, telegram_chat_id')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->findAll();

        $employeeModel = new \App\Models\EmployeeModel();
        $employees = $employeeModel->select("id, TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, ''))) AS name, telegram_chat_id")
            ->where('status', 'active')
            ->orderBy('first_name', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'ok'          => $result['ok'],
            'error'       => $result['error'],
            'synced'      => $result['synced'],
            'subscribers' => $result['subscribers'],
            'vendors'     => $vendors,
            'customers'   => $customers,
            'employees'   => $employees,
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    /**
     * Link a Telegram Chat ID to a vendor, customer, or employee record.
     */
    public function telegramLinkVendor()
    {
        $chatId     = trim((string) $this->request->getPost('chat_id'));
        $entityType = trim((string) ($this->request->getPost('entity_type') ?: 'vendor'));
        $entityId   = (int) ($this->request->getPost('entity_id') ?: $this->request->getPost('vendor_id'));

        if ($chatId === '' || $entityId <= 0 || !in_array($entityType, ['vendor', 'customer', 'employee'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'        => false,
                'error'     => 'Chat ID, type (vendor/customer/employee), and record are required.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($entityType === 'customer') {
            $model = new \App\Models\CustomerModel();
        } elseif ($entityType === 'employee') {
            $model = new \App\Models\EmployeeModel();
        } else {
            $model = new \App\Models\VendorModel();
        }

        $record = $model->find($entityId);
        if (!$record) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'        => false,
                'error'     => ucfirst($entityType) . ' not found.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $model->update($entityId, ['telegram_chat_id' => $chatId]);
        $entityName = $record['name'] ?? trim(($record['first_name'] ?? '') . ' ' . ($record['last_name'] ?? ''));

        return $this->response->setJSON([
            'ok'          => true,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'entity_name' => $entityName,
            'chat_id'     => $chatId,
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    /**
     * Unlink a Telegram Chat ID from a specific vendor, customer, or employee record.
     */
    public function telegramUnlinkEntity()
    {
        $entityType = trim((string) $this->request->getPost('entity_type'));
        $entityId   = (int) $this->request->getPost('entity_id');

        if ($entityId <= 0 || !in_array($entityType, ['vendor', 'customer', 'employee'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'ok'        => false,
                'error'     => 'Invalid entity type or ID.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($entityType === 'customer') {
            $model = new \App\Models\CustomerModel();
        } elseif ($entityType === 'employee') {
            $model = new \App\Models\EmployeeModel();
        } else {
            $model = new \App\Models\VendorModel();
        }

        $model->update($entityId, ['telegram_chat_id' => null]);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Dedicated Telegram Bot Settings & Subscribers page.
     */
    public function telegram()
    {
        $subModel      = new \App\Models\TelegramSubscriberModel();
        $vendorModel   = new \App\Models\VendorModel();
        $customerModel = new \App\Models\CustomerModel();
        $employeeModel = new \App\Models\EmployeeModel();

        return view('settings/telegram', [
            'title'            => 'Telegram Bot Settings',
            'telegram_enabled' => (string) get_setting('telegram_enabled', '1'),
            'has_bot_token'    => trim((string) get_setting('telegram_bot_token', '')) !== '',
            'subscribers'      => $subModel->getAllWithVendor(),
            'vendors'          => $vendorModel->select('id, name, telegram_chat_id')
                ->where('status', 'active')
                ->orderBy('name', 'ASC')
                ->findAll(),
            'customers'        => $customerModel->select('id, name, telegram_chat_id')
                ->where('status', 'active')
                ->orderBy('name', 'ASC')
                ->findAll(),
            'employees'        => $employeeModel->select("id, TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, ''))) AS name, telegram_chat_id")
                ->where('status', 'active')
                ->orderBy('first_name', 'ASC')
                ->findAll(),
        ]);
    }

    /**
     * Save Telegram Bot Settings.
     */
    public function saveTelegram()
    {
        $enabled = $this->request->getPost('telegram_enabled') === '0' ? '0' : '1';
        $token   = trim((string) $this->request->getPost('telegram_bot_token'));

        $this->settingModel->updateSetting('telegram_enabled', $enabled);
        if ($token !== '') {
            $this->settingModel->updateSetting('telegram_bot_token', $token);
        }

        return redirect()->to('settings/telegram')->with('success', 'Telegram Bot settings saved successfully.');
    }

    /**
     * Test Telegram Bot connection (and optionally send a test message to a Chat ID).
     */
    public function testTelegram()
    {
        $token = trim((string) get_setting('telegram_bot_token', ''));
        if ($token === '') {
            return redirect()->to('settings/telegram')->with('error', 'Please save a Telegram Bot Token first.');
        }

        $chatId = trim((string) $this->request->getPost('test_chat_id'));
        if ($chatId !== '') {
            $res = \App\Libraries\TelegramService::sendMessage(
                $token,
                $chatId,
                "<b>Test Notification</b>\nYour Telegram Bot connection from <b>Rasi Handloom Textiles ERP</b> is working!"
            );
            if ($res['ok']) {
                return redirect()->to('settings/telegram')->with('success', "Test message sent successfully to Chat ID {$chatId}.");
            }
            return redirect()->to('settings/telegram')->with('error', 'Telegram test failed: ' . ($res['error'] ?? 'Unknown error'));
        }

        $res = \App\Libraries\TelegramService::getUpdates($token, 1);
        if ($res['ok']) {
            return redirect()->to('settings/telegram')->with('success', 'Telegram Bot Token is valid and connected!');
        }
        return redirect()->to('settings/telegram')->with('error', 'Telegram connection failed: ' . ($res['error'] ?? 'Unknown error'));
    }
}
