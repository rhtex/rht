<?php

namespace App\Controllers;

use App\Models\SettingModel;
use App\Services\Amazon\AmazonSpApiService;

class AmazonSettingsController extends BaseController
{
    protected SettingModel $settingModel;
    protected AmazonSpApiService $amazonService;

    public function __construct()
    {
        $this->settingModel  = new SettingModel();
        $this->amazonService = new AmazonSpApiService();
    }

    public function index()
    {
        $db = db_connect();
        $customers = $db->table('customers')
            ->select('id, name, contact_person')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('settings/amazon', [
            'title'        => 'Amazon Seller Integration Settings',
            'config'       => $this->amazonService->getConfig(),
            'regions'      => AmazonSpApiService::getRegions(),
            'marketplaces' => AmazonSpApiService::getMarketplaces(),
            'customers'    => $customers,
        ]);
    }

    public function save()
    {
        $post = $this->request->getPost();

        $this->settingModel->updateSetting('amazon_enabled', !empty($post['amazon_enabled']) ? '1' : '0');
        $this->settingModel->updateSetting('amazon_seller_id', trim((string) ($post['amazon_seller_id'] ?? '')));
        $this->settingModel->updateSetting('amazon_marketplace_id', trim((string) ($post['amazon_marketplace_id'] ?? 'A21TJRUUN4KGV')));
        $this->settingModel->updateSetting('amazon_region', trim((string) ($post['amazon_region'] ?? 'eu')));
        $this->settingModel->updateSetting('amazon_lwa_client_id', trim((string) ($post['amazon_lwa_client_id'] ?? '')));

        $clientSecret = trim((string) ($post['amazon_lwa_client_secret'] ?? ''));
        if ($clientSecret !== '') {
            $this->settingModel->updateSetting('amazon_lwa_client_secret', $clientSecret);
        }

        $refreshToken = trim((string) ($post['amazon_refresh_token'] ?? ''));
        if ($refreshToken !== '') {
            $this->settingModel->updateSetting('amazon_refresh_token', $refreshToken);
        }

        $this->settingModel->updateSetting('amazon_default_customer_id', trim((string) ($post['amazon_default_customer_id'] ?? '')));
        $this->settingModel->updateSetting('amazon_auto_sync_enabled', !empty($post['amazon_auto_sync_enabled']) ? '1' : '0');

        return redirect()->to('settings/integrations/amazon')->with('success', 'Amazon integration settings saved successfully.');
    }

    public function testConnection()
    {
        $res = $this->amazonService->testConnection();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        if ($res['success']) {
            return redirect()->to('settings/integrations/amazon')->with('success', $res['message']);
        }
        return redirect()->to('settings/integrations/amazon')->with('error', $res['message']);
    }
}
