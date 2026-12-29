<?php

namespace App\Controllers;

use App\Libraries\WhatsAppMetaService;
use App\Libraries\WhatsAppNotifier;
use App\Models\SettingModel;

class WhatsAppSettingsController extends BaseController
{
    protected SettingModel $settingModel;
    protected WhatsAppMetaService $whatsappService;
    protected WhatsAppNotifier $notifier;

    public function __construct()
    {
        $this->settingModel    = new SettingModel();
        $this->whatsappService = new WhatsAppMetaService();
        $this->notifier        = new WhatsAppNotifier();
    }

    public function index()
    {
        $config = $this->whatsappService->getConfig();
        $notifConfig = $this->notifier->getNotificationConfig();
        $cronKey = $this->ensureCronKey();
        $lastSentRow = $this->settingModel->where('setting_key', 'whatsapp_owner_summary_last_sent_date')->first();

        return view('settings/whatsapp', [
            'title'               => 'WhatsApp Meta Cloud API Settings',
            'config'              => array_merge($config, $notifConfig),
            'apiVersions'         => WhatsAppMetaService::getSupportedApiVersions(),
            'isConfigured'        => $this->whatsappService->isConfigured($config),
            'ownerSummaryPreview' => $this->notifier->buildDailyOwnerSummaryText(),
            'cronKey'             => $cronKey,
            'cronUrl'             => site_url('cron/whatsapp/owner-summary?key=' . urlencode($cronKey)),
            'lastSummaryDate'     => (string) ($lastSentRow['setting_value'] ?? ''),
        ]);
    }

    protected function ensureCronKey(): string
    {
        $row = $this->settingModel->where('setting_key', 'whatsapp_cron_key')->first();
        $key = trim((string) ($row['setting_value'] ?? ''));
        if ($key === '') {
            $key = bin2hex(random_bytes(20));
            $this->settingModel->updateSetting('whatsapp_cron_key', $key);
        }
        return $key;
    }

    public function save()
    {
        $post = $this->request->getPost();

        $apiVersion = trim((string) ($post['whatsapp_api_version'] ?? WhatsAppMetaService::DEFAULT_API_VERSION));
        if (!in_array($apiVersion, WhatsAppMetaService::getSupportedApiVersions(), true)) {
            $apiVersion = WhatsAppMetaService::DEFAULT_API_VERSION;
        }

        $countryCode = preg_replace('/\D+/', '', (string) ($post['whatsapp_default_country_code'] ?? WhatsAppMetaService::DEFAULT_COUNTRY_CODE));
        if ($countryCode === '') {
            $countryCode = WhatsAppMetaService::DEFAULT_COUNTRY_CODE;
        }

        $templateLang = trim((string) ($post['whatsapp_default_template_lang'] ?? WhatsAppMetaService::DEFAULT_TEMPLATE_LANG));
        if ($templateLang === '') {
            $templateLang = WhatsAppMetaService::DEFAULT_TEMPLATE_LANG;
        }

        $this->settingModel->updateSetting('whatsapp_enabled', !empty($post['whatsapp_enabled']) ? '1' : '0');
        $this->settingModel->updateSetting('whatsapp_api_version', $apiVersion);
        $this->settingModel->updateSetting('whatsapp_phone_number_id', trim((string) ($post['whatsapp_phone_number_id'] ?? '')));
        $this->settingModel->updateSetting('whatsapp_waba_id', trim((string) ($post['whatsapp_waba_id'] ?? '')));
        $this->settingModel->updateSetting('whatsapp_default_country_code', $countryCode);
        $this->settingModel->updateSetting('whatsapp_default_template_lang', $templateLang);
        $this->settingModel->updateSetting('whatsapp_webhook_verify_token', trim((string) ($post['whatsapp_webhook_verify_token'] ?? '')));

        $this->settingModel->updateSetting('whatsapp_owner_summary_enabled', !empty($post['whatsapp_owner_summary_enabled']) ? '1' : '0');
        $this->settingModel->updateSetting('whatsapp_owner_phone', trim((string) ($post['whatsapp_owner_phone'] ?? '')));
        $this->settingModel->updateSetting('whatsapp_tpl_owner_summary', trim((string) ($post['whatsapp_tpl_owner_summary'] ?? '')));
        $this->settingModel->updateSetting('whatsapp_tpl_invoice', trim((string) ($post['whatsapp_tpl_invoice'] ?? '')));
        $this->settingModel->updateSetting('whatsapp_tpl_dispatch', trim((string) ($post['whatsapp_tpl_dispatch'] ?? '')));

        $accessToken = trim((string) ($post['whatsapp_access_token'] ?? ''));
        if ($accessToken !== '') {
            $this->settingModel->updateSetting('whatsapp_access_token', $accessToken);
        }

        $appSecret = trim((string) ($post['whatsapp_app_secret'] ?? ''));
        if ($appSecret !== '') {
            $this->settingModel->updateSetting('whatsapp_app_secret', $appSecret);
        }

        return redirect()->to('settings/integrations/whatsapp')->with('success', 'WhatsApp Meta API settings saved successfully.');
    }

    public function testConnection()
    {
        $res = $this->whatsappService->testConnection();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        if ($res['success']) {
            return redirect()->to('settings/integrations/whatsapp')->with('success', $res['message']);
        }
        return redirect()->to('settings/integrations/whatsapp')->with('error', $res['message']);
    }

    public function sendTestMessage()
    {
        $to = trim((string) $this->request->getPost('test_phone'));
        $mode = trim((string) $this->request->getPost('test_mode')) === 'text' ? 'text' : 'template';
        $message = trim((string) $this->request->getPost('test_message'));
        $templateName = trim((string) $this->request->getPost('test_template_name'));
        $templateLang = trim((string) $this->request->getPost('test_template_lang'));

        if ($to === '') {
            $res = ['success' => false, 'message' => 'Please enter a recipient WhatsApp number.'];
        } elseif ($mode === 'text') {
            $body = $message !== '' ? $message : 'Test message from RHT ERP via Meta WhatsApp Cloud API.';
            $res = $this->whatsappService->sendText($to, $body);
        } else {
            $tpl = $templateName !== '' ? $templateName : 'hello_world';
            $res = $this->whatsappService->sendTemplate($to, $tpl, $templateLang ?: null);
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        if ($res['success']) {
            return redirect()->to('settings/integrations/whatsapp')->with('success', $res['message']);
        }
        return redirect()->to('settings/integrations/whatsapp')->with('error', $res['message']);
    }

    public function fetchTemplates()
    {
        $res = $this->whatsappService->getMessageTemplates(50);
        return $this->response->setJSON($res);
    }

    public function sendOwnerSummary()
    {
        $overridePhone = trim((string) $this->request->getPost('owner_phone'));
        $res = $this->notifier->sendDailyOwnerSummary($overridePhone !== '' ? $overridePhone : null);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON($res);
        }

        if ($res['success']) {
            return redirect()->to('settings/integrations/whatsapp')->with('success', $res['message']);
        }
        return redirect()->to('settings/integrations/whatsapp')->with('error', $res['message']);
    }

    /**
     * Regenerate the secret token used for the shared-hosting cron URL.
     */
    public function regenerateCronKey()
    {
        $newKey = bin2hex(random_bytes(20));
        $this->settingModel->updateSetting('whatsapp_cron_key', $newKey);

        return redirect()->to('settings/integrations/whatsapp')->with('success', 'Cron secret key regenerated. Please update your cPanel / cron-job.org URL.');
    }

    /**
     * Public token-protected endpoint for shared hosting cron (cPanel curl/wget or cron-job.org).
     * Usage: GET /cron/whatsapp/owner-summary?key=YOUR_SECRET_KEY
     * Optional: &force=1 to bypass the once-per-day guard.
     */
    public function cronOwnerSummary()
    {
        $providedKey = trim((string) $this->request->getGet('key'));
        $row = $this->settingModel->where('setting_key', 'whatsapp_cron_key')->first();
        $storedKey = trim((string) ($row['setting_value'] ?? ''));

        if ($storedKey === '' || $providedKey === '' || !hash_equals($storedKey, $providedKey)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Invalid or missing cron key.',
            ]);
        }

        $notifCfg = $this->notifier->getNotificationConfig();
        if (($notifCfg['whatsapp_owner_summary_enabled'] ?? '0') !== '1') {
            return $this->response->setJSON([
                'success' => false,
                'skipped' => true,
                'message' => 'Daily Owner Summary is disabled in settings.',
            ]);
        }

        $today = date('Y-m-d');
        $force = $this->request->getGet('force') === '1';
        $lastRow = $this->settingModel->where('setting_key', 'whatsapp_owner_summary_last_sent_date')->first();
        $lastSent = trim((string) ($lastRow['setting_value'] ?? ''));

        if (!$force && $lastSent === $today) {
            return $this->response->setJSON([
                'success' => true,
                'skipped' => true,
                'message' => "Already sent today ({$today}). Pass &force=1 to re-send.",
            ]);
        }

        $res = $this->notifier->sendDailyOwnerSummary();
        if (!empty($res['success'])) {
            $this->settingModel->updateSetting('whatsapp_owner_summary_last_sent_date', $today);
        }

        return $this->response->setStatusCode(!empty($res['success']) ? 200 : 500)->setJSON($res);
    }
}
