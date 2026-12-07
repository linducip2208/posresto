<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceWebhookController extends Controller
{
    public function handle(Request $request, string $platform): JsonResponse
    {
        if (!in_array($platform, ['tokopedia', 'shopee', 'lazada'])) {
            return response()->json(['message' => 'Platform tidak didukung'], 400);
        }

        // Token opsional: hanya ditegakkan jika MARKETPLACE_WEBHOOK_TOKEN di-set.
        // Di production token WAJIB di-set (fail-closed) agar endpoint publik
        // ini tidak bisa dipakai spam order oleh siapa pun.
        $expected = (string) config('services.marketplace.webhook_token', '');
        if (app()->environment('production') && $expected === '') {
            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 503);
        }
        if ($expected !== '' && ! hash_equals($expected, (string) $request->header('X-Webhook-Token', ''))) {
            return response()->json(['message' => 'Webhook tidak sah.'], 401);
        }

        $mapping = $this->getMapping($platform);
        $platformOrderId = (string) ($request->input($mapping['order_id']) ?? '');
        if ($platformOrderId === '') {
            return response()->json(['message' => 'ID order marketplace wajib diisi.'], 422);
        }

        // Idempotent: webhook ganda untuk order yang sama tidak duplikat.
        $order = MarketplaceOrder::firstOrCreate(
            ['platform' => $platform, 'platform_order_id' => $platformOrderId],
            [
                'platform_invoice' => $request->input($mapping['invoice']),
                'customer_name' => $request->input($mapping['customer_name']),
                'customer_phone' => $request->input($mapping['customer_phone']),
                'shipping_address' => $request->input($mapping['address']),
                'total_amount' => (float) ($request->input($mapping['total']) ?? 0),
                'shipping_fee' => (float) ($request->input($mapping['shipping_fee']) ?? 0),
                'status' => 'new',
                'raw_payload' => $request->all(),
                'items' => $request->input($mapping['items']),
            ]
        );

        $created = $order->wasRecentlyCreated;

        return response()->json([
            'success' => true,
            'id' => $order->id,
            'platform_order_id' => $order->platform_order_id,
            'duplicate' => ! $created,
        ], $created ? 201 : 200);
    }

    private function getMapping(string $platform): array
    {
        $mappings = [
            'tokopedia' => [
                'order_id' => 'order_id',
                'invoice' => 'invoice_ref',
                'customer_name' => 'buyer.name',
                'customer_phone' => 'buyer.phone',
                'address' => 'shipping.address.full',
                'total' => 'total_amount',
                'shipping_fee' => 'shipping_fee',
                'items' => 'products',
            ],
            'shopee' => [
                'order_id' => 'ordersn',
                'invoice' => 'invoice_no',
                'customer_name' => 'recipient.name',
                'customer_phone' => 'recipient.phone',
                'address' => 'recipient.full_address',
                'total' => 'total_amount',
                'shipping_fee' => 'estimate_shipping_fee',
                'items' => 'item_list',
            ],
            'lazada' => [
                'order_id' => 'order_number',
                'invoice' => 'invoice_number',
                'customer_name' => 'customer.first_name',
                'customer_phone' => 'customer.phone',
                'address' => 'address.shipping.full_address',
                'total' => 'price',
                'shipping_fee' => 'shipping_fee',
                'items' => 'order_items',
            ],
        ];

        return $mappings[$platform];
    }
}
