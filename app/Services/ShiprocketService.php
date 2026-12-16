<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Exception;

class ShiprocketService
{
    protected $email;
    protected $password;
    protected $baseUrl = 'https://apiv2.shiprocket.in';

    public function __construct()
    {
        $this->email = config('services.shiprocket.email', env('SHIPROCKET_EMAIL'));
        $this->password = config('services.shiprocket.password', env('SHIPROCKET_PASSWORD'));
    }

    /**
     * Authenticate and get JWT token, cached for 9 days (valid up to 10 days)
     */
    protected function getToken()
    {
        if (empty($this->email) || empty($this->password)) {
            throw new Exception("Shiprocket credentials not configured in .env (SHIPROCKET_EMAIL, SHIPROCKET_PASSWORD).");
        }

        return Cache::remember('shiprocket_token', now()->addDays(9), function () {
            $response = Http::post("{$this->baseUrl}/v1/external/auth/login", [
                'email' => $this->email,
                'password' => $this->password
            ]);

            if ($response->successful()) {
                return $response->json('token');
            }

            throw new Exception("Failed to authenticate with Shiprocket: " . $response->body());
        });
    }

    /**
     * Create an adhoc order in Shiprocket
     */
    public function createOrder($order)
    {
        $token = $this->getToken();

        // Extract dimension/weight from the first item, or provide defaults
        $weight = 0;
        $items = [];
        
        $orderItems = is_string($order->items) ? json_decode($order->items, true) : $order->items;
        
        foreach ($orderItems as $item) {
            // Check if weight exists on the product
            $itemWeight = isset($item['weight']) ? (float)$item['weight'] : 0.5; // default 500g
            $weight += ($itemWeight * $item['quantity']);
            
            $items[] = [
                'name' => $item['name'] ?? 'Product',
                'sku' => $item['sku'] ?? 'SKU-001',
                'units' => $item['quantity'] ?? 1,
                'selling_price' => $item['price'] ?? 0,
                'discount' => 0,
                'tax' => 0,
                'hsn' => ''
            ];
        }
        
        // Ensure minimum weight required by Shiprocket (usually 0.05 kg)
        if ($weight < 0.05) {
            $weight = 0.5;
        }

        // Map order fields to Shiprocket payload
        $billingAddress = $order->billing_address ?? $order->shipping_address;
        $shippingAddress = $order->shipping_address;

        $payload = [
            'order_id' => $order->order_number . '-' . time(), // Unique order ID
            'order_date' => $order->created_at->format('Y-m-d H:i'),
            'pickup_location' => 'Primary', // Must match their saved pickup location
            'channel_id' => '',
            'comment' => 'Created via API',
            'billing_customer_name' => $billingAddress['name'] ?? $order->user?->name ?? 'Guest',
            'billing_last_name' => '',
            'billing_address' => $billingAddress['address'] ?? 'N/A',
            'billing_address_2' => $billingAddress['door_number'] ?? '',
            'billing_city' => $billingAddress['city'] ?? 'N/A',
            'billing_pincode' => $billingAddress['pincode'] ?? '000000',
            'billing_state' => $billingAddress['state'] ?? 'N/A',
            'billing_country' => 'India',
            'billing_email' => $order->user?->email ?? 'test@example.com',
            'billing_phone' => $billingAddress['phone'] ?? $order->user?->phone ?? '9999999999',
            'shipping_is_billing' => true,
            'shipping_customer_name' => $shippingAddress['name'] ?? $order->user?->name ?? 'Guest',
            'shipping_last_name' => '',
            'shipping_address' => $shippingAddress['address'] ?? 'N/A',
            'shipping_address_2' => $shippingAddress['door_number'] ?? '',
            'shipping_city' => $shippingAddress['city'] ?? 'N/A',
            'shipping_pincode' => $shippingAddress['pincode'] ?? '000000',
            'shipping_country' => 'India',
            'shipping_state' => $shippingAddress['state'] ?? 'N/A',
            'shipping_email' => $order->user?->email ?? 'test@example.com',
            'shipping_phone' => $shippingAddress['phone'] ?? $order->user?->phone ?? '9999999999',
            'order_items' => $items,
            'payment_method' => $order->payment_method === 'cod' ? 'COD' : 'Prepaid',
            'shipping_charges' => $order->shipping_cost ?? 0,
            'giftwrap_charges' => 0,
            'transaction_charges' => 0,
            'total_discount' => 0,
            'sub_total' => $order->total,
            'length' => 10, // Default dimensions in cm
            'breadth' => 10,
            'height' => 10,
            'weight' => $weight, // Weight in kg
        ];

        $response = Http::withToken($token)
            ->post("{$this->baseUrl}/v1/external/orders/create/adhoc", $payload);

        if ($response->successful()) {
            return $response->json();
        }

        throw new Exception("Failed to create Shiprocket order: " . $response->body());
    }

    /**
     * Generate AWB for a specific shipment ID
     */
    public function generateAWB($shipmentId)
    {
        $token = $this->getToken();

        $response = Http::withToken($token)
            ->post("{$this->baseUrl}/v1/external/courier/assign/awb", [
                'shipment_id' => $shipmentId,
            ]);

        if ($response->successful()) {
            $data = $response->json();
            
            // Shiprocket returns AWB code and tracking URL in specific nested structures depending on successful assignment
            if (isset($data['response']['data']['awb_code'])) {
                return [
                    'awb_code' => $data['response']['data']['awb_code'],
                    'tracking_url' => $data['response']['data']['track_url'] ?? "https://shiprocket.co/tracking/" . $data['response']['data']['awb_code']
                ];
            }
            
            // Sometimes it's directly in the root
            if (isset($data['awb_code'])) {
                return [
                    'awb_code' => $data['awb_code'],
                    'tracking_url' => $data['tracking_url'] ?? "https://shiprocket.co/tracking/" . $data['awb_code']
                ];
            }
            
            // Or another structure
            if (isset($data['payload']['awb_code'])) {
                return [
                    'awb_code' => $data['payload']['awb_code'],
                    'tracking_url' => $data['payload']['routing_code'] ?? "https://shiprocket.co/tracking/" . $data['payload']['awb_code'] // sometimes track URL isn't returned, fallback
                ];
            }
        }

        throw new Exception("Failed to generate Shiprocket AWB: " . $response->body());
    }
}
