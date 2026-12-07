<?php

namespace App\Services\Amazon;

use App\Models\AmazonOrderItemModel;
use App\Models\AmazonOrderModel;
use App\Models\SettingModel;

class AmazonSpApiService
{
    protected AmazonOrderModel $orderModel;
    protected AmazonOrderItemModel $itemModel;
    protected SettingModel $settingModel;

    public function __construct()
    {
        $this->orderModel   = new AmazonOrderModel();
        $this->itemModel    = new AmazonOrderItemModel();
        $this->settingModel = new SettingModel();
    }

    public static function getRegions(): array
    {
        return [
            'eu' => [
                'label'    => 'Europe & India (EU / IN / AE)',
                'endpoint' => 'https://sellingpartnerapi-eu.amazon.com',
            ],
            'na' => [
                'label'    => 'North America (US / CA / MX / BR)',
                'endpoint' => 'https://sellingpartnerapi-na.amazon.com',
            ],
            'fe' => [
                'label'    => 'Far East (JP / AU / SG)',
                'endpoint' => 'https://sellingpartnerapi-fe.amazon.com',
            ],
        ];
    }

    public static function getMarketplaces(): array
    {
        return [
            'A21TJRUUN4KGV' => ['name' => 'Amazon.in (India)', 'region' => 'eu', 'currency' => 'INR'],
            'ATVPDKIKX0DER' => ['name' => 'Amazon.com (United States)', 'region' => 'na', 'currency' => 'USD'],
            'A1F83G8C2ARO7P' => ['name' => 'Amazon.co.uk (UK)', 'region' => 'eu', 'currency' => 'GBP'],
            'A1PA6795UKMFR9' => ['name' => 'Amazon.de (Germany)', 'region' => 'eu', 'currency' => 'EUR'],
            'A2VIGQ35RCS4UG' => ['name' => 'Amazon.ae (UAE)', 'region' => 'eu', 'currency' => 'AED'],
            'A1VC38T7YXB528' => ['name' => 'Amazon.co.jp (Japan)', 'region' => 'fe', 'currency' => 'JPY'],
            'A39IBJ37TRP1C6' => ['name' => 'Amazon.com.au (Australia)', 'region' => 'fe', 'currency' => 'AUD'],
        ];
    }

    public function getConfig(): array
    {
        return [
            'amazon_enabled'             => get_setting('amazon_enabled', '0'),
            'amazon_seller_id'           => get_setting('amazon_seller_id', ''),
            'amazon_marketplace_id'      => get_setting('amazon_marketplace_id', 'A21TJRUUN4KGV'),
            'amazon_region'              => get_setting('amazon_region', 'eu'),
            'amazon_lwa_client_id'       => get_setting('amazon_lwa_client_id', ''),
            'amazon_lwa_client_secret'   => get_setting('amazon_lwa_client_secret', ''),
            'amazon_refresh_token'       => get_setting('amazon_refresh_token', ''),
            'amazon_auto_sync_enabled'   => get_setting('amazon_auto_sync_enabled', '0'),
            'amazon_last_sync_at'        => get_setting('amazon_last_sync_at', ''),
        ];
    }

    public function getEndpoint(string $region): string
    {
        $regions = self::getRegions();
        return $regions[$region]['endpoint'] ?? $regions['eu']['endpoint'];
    }

    public function getLwaAccessToken(array $config): array
    {
        if (empty($config['amazon_lwa_client_id']) || empty($config['amazon_lwa_client_secret']) || empty($config['amazon_refresh_token'])) {
            return ['success' => false, 'message' => 'Missing LWA Client ID, Client Secret, or Refresh Token in Amazon settings.'];
        }

        $ch = curl_init('https://api.amazon.com/auth/o2/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type'    => 'refresh_token',
                'refresh_token' => $config['amazon_refresh_token'],
                'client_id'     => $config['amazon_lwa_client_id'],
                'client_secret' => $config['amazon_lwa_client_secret'],
            ]),
        ]);

        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'message' => 'LWA Token Request Error: ' . $err];
        }

        $json = json_decode((string) $body, true);
        if ($code >= 400 || empty($json['access_token'])) {
            $errMsg = $json['error_description'] ?? $json['error'] ?? ('HTTP ' . $code);
            return ['success' => false, 'message' => 'Amazon LWA Authentication Failed: ' . $errMsg];
        }

        return ['success' => true, 'access_token' => $json['access_token']];
    }

    protected function spApiGet(string $endpoint, string $path, array $query, string $accessToken): array
    {
        $url = rtrim($endpoint, '/') . $path;
        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'x-amz-access-token: ' . $accessToken,
                'Accept: application/json',
                'User-Agent: RasiDevERP/1.0 (Language=PHP)',
            ],
        ]);

        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            return ['success' => false, 'message' => 'SP-API Request Error: ' . $err, 'http_code' => $code];
        }

        $json = json_decode((string) $body, true);
        if ($code >= 400) {
            $errMsg = $json['errors'][0]['message'] ?? ('SP-API HTTP ' . $code);
            return ['success' => false, 'message' => $errMsg, 'http_code' => $code, 'data' => $json];
        }

        return ['success' => true, 'http_code' => $code, 'data' => $json];
    }

    public function testConnection(): array
    {
        $config = $this->getConfig();
        $tokenRes = $this->getLwaAccessToken($config);
        if (!$tokenRes['success']) {
            return $tokenRes;
        }

        $endpoint      = $this->getEndpoint($config['amazon_region'] ?? 'eu');
        $marketplaceId = $config['amazon_marketplace_id'] ?: 'A21TJRUUN4KGV';

        // Primary check: marketplaceParticipations
        $res = $this->spApiGet($endpoint, '/sellers/v1/marketplaceParticipations', [], $tokenRes['access_token']);
        if ($res['success']) {
            $count = count($res['data']['payload'] ?? []);
            return [
                'success' => true,
                'message' => "Connected to Amazon SP-API successfully. {$count} marketplace participation(s) verified.",
            ];
        }

        // Fallback check: Orders API directly (some private apps only enable Orders role)
        if ((int) ($res['http_code'] ?? 0) === 403) {
            $ordersRes = $this->spApiGet($endpoint, '/orders/v0/orders', [
                'MarketplaceIds'    => $marketplaceId,
                'CreatedAfter'      => gmdate('Y-m-d\TH:i:s\Z', strtotime('-1 day')),
                'MaxResultsPerPage' => 1,
            ], $tokenRes['access_token']);

            if ($ordersRes['success']) {
                return [
                    'success' => true,
                    'message' => 'Connected to Amazon SP-API Orders API successfully (Orders role verified).',
                ];
            }

            if ((int) ($ordersRes['http_code'] ?? 0) === 403) {
                return [
                    'success' => false,
                    'message' => 'Access to requested resource is denied (HTTP 403). In Seller Central -> Develop Apps -> Edit App, ensure the "Orders" role is checked and approved, then click "Authorize" again to generate a NEW Refresh Token and update it here.',
                ];
            }

            return $ordersRes;
        }

        return $res;
    }

    public function pullOrders(int $days = 30): array
    {
        $config = $this->getConfig();
        if (($config['amazon_enabled'] ?? '0') !== '1') {
            return ['success' => false, 'message' => 'Amazon integration is disabled. Enable it in Settings -> Integrations -> Amazon Seller.'];
        }

        $tokenRes = $this->getLwaAccessToken($config);
        if (!$tokenRes['success']) {
            return $tokenRes;
        }

        $endpoint      = $this->getEndpoint($config['amazon_region'] ?? 'eu');
        $marketplaceId = $config['amazon_marketplace_id'] ?: 'A21TJRUUN4KGV';
        $createdAfter  = gmdate('Y-m-d\TH:i:s\Z', strtotime("-{$days} days"));

        $res = $this->spApiGet($endpoint, '/orders/v0/orders', [
            'MarketplaceIds' => $marketplaceId,
            'CreatedAfter'   => $createdAfter,
        ], $tokenRes['access_token']);

        if (!$res['success']) {
            return $res;
        }

        $orders = $res['data']['payload']['Orders'] ?? [];
        $imported = 0;
        $updated  = 0;

        foreach ($orders as $o) {
            $amzOrderId = $o['AmazonOrderId'] ?? '';
            if ($amzOrderId === '') {
                continue;
            }

            $existing = $this->orderModel->where('amazon_order_id', $amzOrderId)->first();
            $shipAddr = $o['ShippingAddress'] ?? [];
            $orderTotal = (float) ($o['OrderTotal']['Amount'] ?? 0);

            $orderData = [
                'amazon_order_id'        => $amzOrderId,
                'purchase_date'          => !empty($o['PurchaseDate']) ? date('Y-m-d H:i:s', strtotime($o['PurchaseDate'])) : null,
                'last_update_date'       => !empty($o['LastUpdateDate']) ? date('Y-m-d H:i:s', strtotime($o['LastUpdateDate'])) : null,
                'order_status'           => $o['OrderStatus'] ?? 'Pending',
                'fulfillment_channel'    => $o['FulfillmentChannel'] ?? 'MFN',
                'sales_channel'          => $o['SalesChannel'] ?? 'Amazon.in',
                'buyer_name'             => $o['BuyerInfo']['BuyerName'] ?? ($shipAddr['Name'] ?? null),
                'buyer_email'            => $o['BuyerInfo']['BuyerEmail'] ?? null,
                'shipping_address_line1' => $shipAddr['AddressLine1'] ?? null,
                'shipping_city'          => $shipAddr['City'] ?? null,
                'shipping_state'         => $shipAddr['StateOrRegion'] ?? null,
                'shipping_postal_code'   => $shipAddr['PostalCode'] ?? null,
                'shipping_country'       => $shipAddr['CountryCode'] ?? 'IN',
                'payment_method'         => $o['PaymentMethod'] ?? 'Prepaid',
                'order_total'            => $orderTotal,
                'currency'               => $o['OrderTotal']['CurrencyCode'] ?? 'INR',
                'raw_payload'            => json_encode($o),
            ];

            if ($existing) {
                $orderData['net_payout'] = max(0, $orderTotal - (float) ($existing['marketplace_fee'] ?? 0));
                $this->orderModel->update($existing['id'], $orderData);
                $orderIdFk = (int) $existing['id'];
                $updated++;
            } else {
                $orderData['erp_processing_status'] = $this->mapDefaultProcessingStatus($orderData['order_status']);
                $orderData['net_payout']            = $orderTotal;
                $orderIdFk = (int) $this->orderModel->insert($orderData, true);
                $imported++;
            }

            // Pull order items
            $itemsRes = $this->spApiGet($endpoint, "/orders/v0/orders/{$amzOrderId}/orderItems", [], $tokenRes['access_token']);
            if ($itemsRes['success'] && !empty($itemsRes['data']['payload']['OrderItems'])) {
                $this->syncOrderItemsFromApi($orderIdFk, $itemsRes['data']['payload']['OrderItems']);
            }
        }

        $this->settingModel->updateSetting('amazon_last_sync_at', date('Y-m-d H:i:s'));

        return [
            'success'  => true,
            'message'  => "Amazon sync complete: {$imported} new order(s) imported, {$updated} order(s) updated.",
            'imported' => $imported,
            'updated'  => $updated,
        ];
    }

    protected function syncOrderItemsFromApi(int $orderIdFk, array $apiItems): void
    {
        $this->itemModel->where('amazon_order_id_fk', $orderIdFk)->delete();
        $taxTotal      = 0.0;
        $shippingTotal = 0.0;
        $discountTotal = 0.0;

        foreach ($apiItems as $item) {
            $sku           = trim((string) ($item['SellerSKU'] ?? ''));
            $title         = trim((string) ($item['Title'] ?? ''));
            $qtyOrdered    = (int) ($item['QuantityOrdered'] ?? 1);
            $qtyShipped    = (int) ($item['QuantityShipped'] ?? 0);
            $itemPrice     = (float) ($item['ItemPrice']['Amount'] ?? 0);
            $itemTax       = (float) ($item['ItemTax']['Amount'] ?? 0);
            $shippingPrice = (float) ($item['ShippingPrice']['Amount'] ?? 0);
            $shippingTax   = (float) ($item['ShippingTax']['Amount'] ?? 0);
            $promoDiscount = (float) ($item['PromotionDiscount']['Amount'] ?? 0);

            $lineTotal = ($itemPrice + $itemTax + $shippingPrice + $shippingTax) - $promoDiscount;
            $taxTotal      += $itemTax + $shippingTax;
            $shippingTotal += $shippingPrice;
            $discountTotal += $promoDiscount;

            $this->itemModel->insert([
                'amazon_order_id_fk' => $orderIdFk,
                'order_item_id'      => $item['OrderItemId'] ?? null,
                'asin'               => $item['ASIN'] ?? null,
                'seller_sku'         => $sku ?: null,
                'product_id'         => null,
                'title'              => $title ?: null,
                'quantity_ordered'   => $qtyOrdered,
                'quantity_shipped'   => $qtyShipped,
                'item_price'         => $itemPrice,
                'item_tax'           => $itemTax,
                'shipping_price'     => $shippingPrice,
                'shipping_tax'       => $shippingTax,
                'promotion_discount' => $promoDiscount,
                'line_total'         => $lineTotal,
            ]);
        }

        $this->orderModel->update($orderIdFk, [
            'tax_total'      => $taxTotal,
            'shipping_total' => $shippingTotal,
            'discount_total' => $discountTotal,
        ]);
    }

    /**
     * Imports a standard Amazon Seller Central Order Report (.tsv, .txt, or .csv).
     */
    public function importReportFile(string $filePath): array
    {
        if (!is_file($filePath)) {
            return ['success' => false, 'message' => 'Uploaded report file not found.'];
        }

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return ['success' => false, 'message' => 'Unable to open uploaded file.'];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return ['success' => false, 'message' => 'Uploaded file is empty.'];
        }

        // Detect delimiter (Amazon Seller Central reports are usually tab-delimited)
        $delimiter = (substr_count($firstLine, "\t") >= substr_count($firstLine, ',')) ? "\t" : ',';
        rewind($handle);

        $rawHeaders = fgetcsv($handle, 0, $delimiter);
        if (!$rawHeaders || count($rawHeaders) < 2) {
            fclose($handle);
            return ['success' => false, 'message' => 'Invalid report header format.'];
        }

        $headers = array_map(static function ($h) {
            $h = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
            return strtolower(trim($h));
        }, $rawHeaders);

        $groupedOrders = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = trim((string) ($row[$idx] ?? ''));
            }

            $amzOrderId = $assoc['amazon-order-id'] ?? ($assoc['order-id'] ?? '');
            if ($amzOrderId === '') {
                continue;
            }
            $groupedOrders[$amzOrderId][] = $assoc;
        }
        fclose($handle);

        if (empty($groupedOrders)) {
            return ['success' => false, 'message' => 'No valid Amazon orders found in the uploaded file (expected amazon-order-id column).'];
        }

        $imported = 0;
        $updated  = 0;

        foreach ($groupedOrders as $amzOrderId => $rows) {
            $first         = $rows[0];
            $purchaseDate  = !empty($first['purchase-date']) ? date('Y-m-d H:i:s', strtotime($first['purchase-date'])) : date('Y-m-d H:i:s');
            $orderStatus   = $first['order-status'] ?? 'Unshipped';
            $channel       = $first['fulfillment-channel'] ?? 'MFN';
            $salesChannel  = $first['sales-channel'] ?? 'Amazon.in';

            $orderTotal    = 0.0;
            $taxTotal      = 0.0;
            $shippingTotal = 0.0;
            $discountTotal = 0.0;

            foreach ($rows as $r) {
                $ip = (float) ($r['item-price'] ?? 0);
                $it = (float) ($r['item-tax'] ?? 0);
                $sp = (float) ($r['shipping-price'] ?? 0);
                $st = (float) ($r['shipping-tax'] ?? 0);
                $pd = abs((float) ($r['item-promotion-discount'] ?? ($r['promotion-discount'] ?? 0)));

                $orderTotal    += ($ip + $it + $sp + $st) - $pd;
                $taxTotal      += ($it + $st);
                $shippingTotal += $sp;
                $discountTotal += $pd;
            }

            $existing = $this->orderModel->where('amazon_order_id', $amzOrderId)->first();
            $orderPayload = [
                'amazon_order_id'        => $amzOrderId,
                'purchase_date'          => $purchaseDate,
                'last_update_date'       => !empty($first['last-updated-date']) ? date('Y-m-d H:i:s', strtotime($first['last-updated-date'])) : $purchaseDate,
                'order_status'           => $orderStatus,
                'fulfillment_channel'    => (stripos($channel, 'Amazon') !== false || strtoupper($channel) === 'AFN') ? 'AFN' : 'MFN',
                'sales_channel'          => $salesChannel,
                'buyer_name'             => $first['buyer-name'] ?: ($first['recipient-name'] ?? null),
                'buyer_email'            => $first['buyer-email'] ?? null,
                'buyer_phone'            => $first['buyer-phone-number'] ?? ($first['ship-phone-number'] ?? null),
                'shipping_address_line1' => $first['ship-address-1'] ?? null,
                'shipping_city'          => $first['ship-city'] ?? null,
                'shipping_state'         => $first['ship-state'] ?? null,
                'shipping_postal_code'   => $first['ship-postal-code'] ?? null,
                'shipping_country'       => $first['ship-country'] ?? 'IN',
                'payment_method'         => $first['payment-method'] ?? 'Prepaid',
                'order_total'            => $orderTotal,
                'currency'               => $first['currency'] ?? 'INR',
                'tax_total'              => $taxTotal,
                'shipping_total'         => $shippingTotal,
                'discount_total'         => $discountTotal,
            ];

            if ($existing) {
                $orderPayload['net_payout'] = max(0, $orderTotal - (float) ($existing['marketplace_fee'] ?? 0));
                $this->orderModel->update($existing['id'], $orderPayload);
                $orderIdFk = (int) $existing['id'];
                $updated++;
            } else {
                $orderPayload['erp_processing_status'] = $this->mapDefaultProcessingStatus($orderStatus);
                $orderPayload['net_payout']            = $orderTotal;
                $orderIdFk = (int) $this->orderModel->insert($orderPayload, true);
                $imported++;
            }

            $this->itemModel->where('amazon_order_id_fk', $orderIdFk)->delete();
            foreach ($rows as $r) {
                $sku   = trim((string) ($r['sku'] ?? ($r['seller-sku'] ?? '')));
                $title = trim((string) ($r['product-name'] ?? ''));
                $qty   = (int) ($r['quantity-purchased'] ?? ($r['quantity'] ?? 1));
                $ip    = (float) ($r['item-price'] ?? 0);
                $it    = (float) ($r['item-tax'] ?? 0);
                $sp    = (float) ($r['shipping-price'] ?? 0);
                $st    = (float) ($r['shipping-tax'] ?? 0);
                $pd    = abs((float) ($r['item-promotion-discount'] ?? ($r['promotion-discount'] ?? 0)));

                $this->itemModel->insert([
                    'amazon_order_id_fk' => $orderIdFk,
                    'order_item_id'      => $r['order-item-id'] ?? null,
                    'asin'               => $r['asin'] ?? null,
                    'seller_sku'         => $sku ?: null,
                    'product_id'         => null,
                    'title'              => $title ?: null,
                    'quantity_ordered'   => max(1, $qty),
                    'quantity_shipped'   => ($orderStatus === 'Shipped') ? max(1, $qty) : 0,
                    'item_price'         => $ip,
                    'item_tax'           => $it,
                    'shipping_price'     => $sp,
                    'shipping_tax'       => $st,
                    'promotion_discount' => $pd,
                    'line_total'         => ($ip + $it + $sp + $st) - $pd,
                ]);
            }
        }

        $this->settingModel->updateSetting('amazon_last_sync_at', date('Y-m-d H:i:s'));

        return [
            'success'  => true,
            'message'  => "Seller report imported: {$imported} new order(s), {$updated} order(s) updated.",
            'imported' => $imported,
            'updated'  => $updated,
        ];
    }

    protected function mapDefaultProcessingStatus(string $amazonStatus): string
    {
        $s = strtolower($amazonStatus);
        if (str_contains($s, 'shipped')) {
            return 'Shipped';
        }
        if (str_contains($s, 'cancel') || str_contains($s, 'unfulfillable')) {
            return 'Cancelled';
        }
        return 'New';
    }
}
