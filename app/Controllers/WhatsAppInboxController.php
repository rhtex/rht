<?php

namespace App\Controllers;

use App\Libraries\WhatsAppMetaService;
use App\Models\WhatsAppMessageModel;

class WhatsAppInboxController extends BaseController
{
    protected WhatsAppMessageModel $messageModel;
    protected WhatsAppMetaService $meta;

    public function __construct()
    {
        $this->messageModel = new WhatsAppMessageModel();
        $this->meta         = new WhatsAppMetaService();
    }

    /**
     * Render the WhatsApp-style inbox page.
     */
    public function index()
    {
        $selectedPhone = preg_replace('/\D+/', '', (string) $this->request->getGet('phone'));
        $search = trim((string) $this->request->getGet('q'));

        $conversations = $this->messageModel->getConversations($search);
        $messages = [];
        $activeContact = null;

        if ($selectedPhone !== '') {
            $this->messageModel->markConversationRead($selectedPhone);
            $messages = $this->messageModel->getMessagesForPhone($selectedPhone);
            $resolved = $this->messageModel->resolveContactName($selectedPhone);
            $activeContact = [
                'phone' => $selectedPhone,
                'name'  => $resolved ?: ('+' . $selectedPhone),
            ];
            // Ensure refreshed unread count reflects opened conversation
            foreach ($conversations as &$conv) {
                if ($conv['contact_phone'] === $selectedPhone) {
                    $conv['unread_count'] = 0;
                    if (!empty($conv['contact_name'])) {
                        $activeContact['name'] = $conv['contact_name'];
                    }
                }
            }
            unset($conv);
        }

        // Load customers & vendors for "New Chat" picker
        $db = \Config\Database::connect();
        $quickContacts = [];
        if ($db->tableExists('customers')) {
            $custs = $db->table('customers')
                ->select('name, whatsapp_number, phone')
                ->groupStart()
                    ->where('whatsapp_number !=', '')
                    ->orWhere('phone !=', '')
                ->groupEnd()
                ->orderBy('name', 'ASC')
                ->limit(100)
                ->get()
                ->getResultArray();
            foreach ($custs as $c) {
                $num = trim((string) ($c['whatsapp_number'] ?: $c['phone']));
                if ($num !== '') {
                    $quickContacts[] = ['type' => 'Customer', 'name' => $c['name'], 'phone' => $num];
                }
            }
        }
        if ($db->tableExists('vendors')) {
            $vends = $db->table('vendors')
                ->select('name, whatsapp_number, phone')
                ->groupStart()
                    ->where('whatsapp_number !=', '')
                    ->orWhere('phone !=', '')
                ->groupEnd()
                ->orderBy('name', 'ASC')
                ->limit(100)
                ->get()
                ->getResultArray();
            foreach ($vends as $v) {
                $num = trim((string) ($v['whatsapp_number'] ?: $v['phone']));
                if ($num !== '') {
                    $quickContacts[] = ['type' => 'Vendor', 'name' => $v['name'], 'phone' => $num];
                }
            }
        }

        return view('whatsapp/index', [
            'title'         => 'WhatsApp Inbox',
            'conversations' => $conversations,
            'messages'      => $messages,
            'activeContact' => $activeContact,
            'selectedPhone' => $selectedPhone,
            'search'        => $search,
            'isConfigured'  => $this->meta->isConfigured(),
            'quickContacts' => $quickContacts,
            'tableReady'    => $this->messageModel->tableReady(),
        ]);
    }

    /**
     * AJAX endpoint: fetch conversations list for live polling.
     */
    public function conversations()
    {
        $search = trim((string) $this->request->getGet('q'));
        return $this->response->setJSON([
            'success'       => true,
            'conversations' => $this->messageModel->getConversations($search),
            'unread_total'  => $this->messageModel->getUnreadCount(),
        ]);
    }

    /**
     * AJAX endpoint: fetch messages for a specific phone number and mark inbound as read.
     */
    public function messages(string $phone)
    {
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if ($cleanPhone === '') {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Invalid phone number.']);
        }

        $this->messageModel->markConversationRead($cleanPhone);
        $messages = $this->messageModel->getMessagesForPhone($cleanPhone);

        return $this->response->setJSON([
            'success'  => true,
            'phone'    => $cleanPhone,
            'name'     => $this->messageModel->resolveContactName($cleanPhone) ?: ('+' . $cleanPhone),
            'messages' => $messages,
        ]);
    }

    /**
     * AJAX endpoint: send a reply text message via official Meta WhatsApp Cloud API.
     */
    public function send()
    {
        $phone = trim((string) $this->request->getPost('phone'));
        $body  = trim((string) $this->request->getPost('message'));

        if ($phone === '' || $body === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Phone number and message are required.',
            ]);
        }

        $formatted = $this->meta->formatPhone($phone);
        if ($formatted === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid phone number format.',
            ]);
        }

        $res = $this->meta->sendText($formatted, $body);
        $res['phone'] = $formatted;
        if (!empty($res['success'])) {
            $res['messages'] = $this->messageModel->getMessagesForPhone($formatted);
        }

        return $this->response->setJSON($res);
    }
}
