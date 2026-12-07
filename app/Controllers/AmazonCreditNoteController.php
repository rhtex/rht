<?php

namespace App\Controllers;

use App\Models\AmazonCreditNoteItemModel;
use App\Models\AmazonCreditNoteModel;
use App\Models\AmazonOrderModel;
use App\Services\Amazon\AmazonSchemaService;

class AmazonCreditNoteController extends BaseController
{
    protected AmazonCreditNoteModel $noteModel;
    protected AmazonCreditNoteItemModel $itemModel;
    protected AmazonOrderModel $orderModel;

    public function __construct()
    {
        AmazonSchemaService::ensureTablesExist();
        $this->noteModel  = new AmazonCreditNoteModel();
        $this->itemModel  = new AmazonCreditNoteItemModel();
        $this->orderModel = new AmazonOrderModel();
    }

    public function index()
    {
        $filters = [
            'search'      => $this->request->getGet('search'),
            'return_type' => $this->request->getGet('return_type'),
            'status'      => $this->request->getGet('status'),
            'from_date'   => $this->request->getGet('from_date'),
            'to_date'     => $this->request->getGet('to_date'),
        ];

        return view('amazon_credit_notes/index', [
            'title'       => 'Amazon Credit Notes & Returns',
            'creditNotes' => $this->noteModel->getFiltered($filters),
            'stats'       => $this->noteModel->getSummaryStats(),
            'filters'     => $filters,
        ]);
    }

    public function create()
    {
        $orderId = (int) ($this->request->getGet('order_id') ?? 0);
        $sourceOrder = $orderId > 0 ? $this->orderModel->findWithItems($orderId) : null;

        $recentOrders = $this->orderModel
            ->select('id, amazon_order_id, buyer_name, purchase_date, order_total')
            ->orderBy('id', 'DESC')
            ->limit(100)
            ->findAll();

        return view('amazon_credit_notes/create', [
            'title'            => 'New Amazon Credit Note',
            'creditNoteNumber' => $this->noteModel->generateNumber(),
            'sourceOrder'      => $sourceOrder,
            'recentOrders'     => $recentOrders,
        ]);
    }

    public function store()
    {
        $post = $this->request->getPost();

        $cnNumber = trim((string) ($post['credit_note_number'] ?? '')) ?: $this->noteModel->generateNumber();
        $titles   = $post['item_title'] ?? [];

        if (empty($titles) || !is_array($titles)) {
            return redirect()->back()->withInput()->with('error', 'Please add at least one line item.');
        }

        $skus       = $post['item_sku'] ?? [];
        $asins      = $post['item_asin'] ?? [];
        $qtys       = $post['item_qty'] ?? [];
        $unitPrices = $post['item_price'] ?? [];
        $taxes      = $post['item_tax'] ?? [];

        $subtotal = 0.0;
        $taxTotal = 0.0;
        $itemsToInsert = [];

        foreach ($titles as $idx => $title) {
            $title = trim((string) $title);
            if ($title === '') {
                continue;
            }
            $qty       = max(1, (int) ($qtys[$idx] ?? 1));
            $unitPrice = (float) ($unitPrices[$idx] ?? 0);
            $taxAmt    = (float) ($taxes[$idx] ?? 0);
            $lineSub   = $qty * $unitPrice;
            $lineTotal = $lineSub + $taxAmt;

            $subtotal += $lineSub;
            $taxTotal += $taxAmt;

            $itemsToInsert[] = [
                'seller_sku' => trim((string) ($skus[$idx] ?? '')) ?: null,
                'asin'       => trim((string) ($asins[$idx] ?? '')) ?: null,
                'title'      => $title,
                'quantity'   => $qty,
                'unit_price' => $unitPrice,
                'tax_amount' => $taxAmt,
                'line_total' => $lineTotal,
            ];
        }

        if (empty($itemsToInsert)) {
            return redirect()->back()->withInput()->with('error', 'Please enter valid item details.');
        }

        $restockingFee = max(0, (float) ($post['restocking_fee'] ?? 0));
        $refundAmount  = max(0, ($subtotal + $taxTotal) - $restockingFee);

        $orderFk = !empty($post['amazon_order_id_fk']) ? (int) $post['amazon_order_id_fk'] : null;
        $amzOrderNo = trim((string) ($post['amazon_order_id'] ?? '')) ?: null;

        if ($orderFk && !$amzOrderNo) {
            $ord = $this->orderModel->find($orderFk);
            $amzOrderNo = $ord['amazon_order_id'] ?? null;
        }

        $db = db_connect();
        $db->transStart();

        $cnId = (int) $this->noteModel->insert([
            'credit_note_number' => $cnNumber,
            'amazon_order_id_fk' => $orderFk,
            'amazon_order_id'    => $amzOrderNo,
            'credit_note_date'   => !empty($post['credit_note_date']) ? $post['credit_note_date'] : date('Y-m-d'),
            'return_type'        => trim((string) ($post['return_type'] ?? 'Customer Return')),
            'buyer_name'         => trim((string) ($post['buyer_name'] ?? '')) ?: null,
            'reason'             => trim((string) ($post['reason'] ?? '')) ?: null,
            'subtotal'           => $subtotal,
            'tax_amount'         => $taxTotal,
            'restocking_fee'     => $restockingFee,
            'refund_amount'      => $refundAmount,
            'currency'           => 'INR',
            'status'             => trim((string) ($post['status'] ?? 'Issued')),
            'notes'              => trim((string) ($post['notes'] ?? '')) ?: null,
        ], true);

        foreach ($itemsToInsert as $item) {
            $item['credit_note_id'] = $cnId;
            $this->itemModel->insert($item);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Failed to create Amazon Credit Note.');
        }

        return redirect()->to("amazon_credit_notes/view/{$cnId}")->with('success', "Amazon Credit Note {$cnNumber} created.");
    }

    public function view(int $id)
    {
        $note = $this->noteModel->findWithItems($id);
        if (!$note) {
            return redirect()->to('amazon_credit_notes')->with('error', 'Amazon Credit Note not found.');
        }

        return view('amazon_credit_notes/view', [
            'title' => 'Credit Note ' . $note['credit_note_number'],
            'note'  => $note,
        ]);
    }

    public function updateStatus(int $id)
    {
        $note = $this->noteModel->find($id);
        if (!$note) {
            return redirect()->to('amazon_credit_notes')->with('error', 'Amazon Credit Note not found.');
        }

        $status = trim((string) ($this->request->getPost('status') ?? $note['status']));
        $this->noteModel->update($id, ['status' => $status]);

        return redirect()->to("amazon_credit_notes/view/{$id}")->with('success', "Credit Note status updated to {$status}.");
    }

    public function delete(int $id)
    {
        $note = $this->noteModel->find($id);
        if (!$note) {
            return redirect()->to('amazon_credit_notes')->with('error', 'Amazon Credit Note not found.');
        }

        $this->noteModel->delete($id);
        return redirect()->to('amazon_credit_notes')->with('success', "Credit Note {$note['credit_note_number']} deleted.");
    }
}
