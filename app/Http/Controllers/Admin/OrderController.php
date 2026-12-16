<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        // Automatically mark old shipped orders as delivered
        Order::autoUpdateShippedToDelivered();

        $perPage = $request->get('per_page', 10); // Default 10 to match your screenshot
        $search = $request->get('search');
        $status = $request->get('status'); // e.g., pending, processing, etc.

        // Base query with user and items count
        $query = Order::query()
            ->with('user')
            ->withCount('items');

        // Search: order number, customer name, email, phone, address
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereJsonContains('shipping_address->phone', $search)
                    ->orWhereJsonContains('shipping_address->address', "%{$search}%")
                    ->orWhereJsonContains('shipping_address->city', "%{$search}%");
            });
        }

        // Filter by status
        if ($status && in_array($status, ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled', 'returned', 'return_requested', 'return_rejected', 'completed'])) {
            if (in_array($status, ['confirmed', 'processing', 'shipped', 'delivered', 'returned', 'return_requested', 'return_rejected', 'completed'])) {
                $query->where('status', $status)->where('payment_status', 'paid');
            } else {
                $query->where('status', $status);
            }
        }

        // Sort by latest
        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        // Stats for Top Bar
        $stats = [
            'total' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'confirmed' => Order::where('status', 'confirmed')->where('payment_status', 'paid')->count(),
            'processing' => Order::where('status', 'processing')->where('payment_status', 'paid')->count(),
            'shipped' => Order::where('status', 'shipped')->where('payment_status', 'paid')->count(),
            'delivered' => Order::where('status', 'delivered')->where('payment_status', 'paid')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
            'returned' => Order::where('status', 'returned')->where('payment_status', 'paid')->count(),
            'return_requested' => Order::where('status', 'return_requested')->where('payment_status', 'paid')->count(),
            'return_rejected' => Order::where('status', 'return_rejected')->where('payment_status', 'paid')->count(),
        ];

        return view('admin.orders.index', compact('orders', 'stats'));
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'items.comboPack', 'user']);
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled,returned,return_requested,return_rejected,completed',
            'return_rejection_reason' => 'nullable|string',
            'tracking_number' => 'nullable|string',
            'tracking_link' => 'nullable|string',
            'shipment_method' => 'nullable|in:manual,shiprocket'
        ]);

        $data = ['status' => $request->status];

        if ($request->status === 'shipped') {
            if (!$order->shipped_at) {
                $data['shipped_at'] = now();
            }
            
            $data['shipment_method'] = $request->input('shipment_method', 'manual');
            
            if ($data['shipment_method'] === 'shiprocket') {
                try {
                    $shiprocketService = app(\App\Services\ShiprocketService::class);
                    $shiprocketOrder = $shiprocketService->createOrder($order);
                    $shipmentId = $shiprocketOrder['shipment_id'] ?? $shiprocketOrder['response']['data']['shipment_id'] ?? null;
                    
                    if ($shipmentId) {
                        $data['shiprocket_order_id'] = $shiprocketOrder['order_id'] ?? null;
                        $data['shiprocket_shipment_id'] = $shipmentId;
                        
                        $awbResult = $shiprocketService->generateAWB($shipmentId);
                        
                        $data['tracking_number'] = $awbResult['awb_code'];
                        $data['tracking_link'] = $awbResult['tracking_url'];
                    } else {
                        return back()->with('error', 'Shiprocket order created but no shipment ID returned.');
                    }
                } catch (\Exception $e) {
                    return back()->with('error', 'Shiprocket Error: ' . $e->getMessage());
                }
            } else {
                $request->validate(['tracking_number' => 'required|string']);
                $data['tracking_number'] = $request->tracking_number;
                $data['tracking_link'] = $request->tracking_link;
            }
        }

        if ($request->status === 'delivered' && !$order->delivered_at) {
            $data['delivered_at'] = now();
        }

        if ($request->status === 'return_rejected') {
            $data['return_rejection_reason'] = $request->input('return_rejection_reason', 'Rejected by admin');
        }

        if ($request->status === 'cancelled' && $order->status !== 'cancelled') {
            $tempCartService = app(\App\Services\TempCartService::class);
            foreach ($order->items as $item) {
                $tempCartService->restoreStock($item);
            }
        }

        $order->update($data);

        // The email for order shipped has been intentionally removed per user request

        return back()->with('success', 'Order status updated successfully.');
    }

    // Optional: Update Payment Status (for "Change Payment Status" button)
    public function updatePaymentStatus(Request $request, Order $order)
    {
        $request->validate([
            'payment_status' => 'required|in:pending,paid,failed,refunded'
        ]);

        $order->update(['payment_status' => $request->payment_status]);

        return back()->with('success', 'Payment status updated successfully.');
    }

    public function generateInvoice($order_id)
    {
        $order = Order::with(['items.product', 'items.comboPack', 'couponUsage.coupon'])->findOrFail($order_id);

        // Prevent generating an invoice if payment is still pending/failed
        if (!in_array($order->payment_status, ['paid', 'refunded'])) {
            return back()->with('error', 'Cannot generate an invoice for an unpaid order.');
        }

        $gstSettings = \App\Models\HeaderFooter::first();

        $billingAddress = $order->billing_address;
        if (empty($billingAddress) || !isset($billingAddress['name'])) {
            $billingAddress = $order->shipping_address;
        }
        
        $shippingAddress = $order->shipping_address;
        if (empty($shippingAddress) || empty($shippingAddress['address'])) {
            $shippingAddress = $billingAddress;
        }

        $data = [
            'invoice_number' => $order->order_number,
            'order_date' => $order->created_at->format('d/M/Y'),
            'payment_status' => $order->payment_status,
            'store_logo' => asset('assets/images/logo/logo.png'),
            'store_name' => $gstSettings->header_title ?? 'Plantsware',
            'store_address' => $gstSettings->address ?? 'Plantsware Admin, Tamil Nadu',
            'store_email' => $gstSettings->email ?? 'support@plantsware.in',
            'store_phone' => $gstSettings->mobile_no ?? '+91 98765 43210',
            'customer_name' => collect($billingAddress)->get('name') ?? ($order->user->name ?? 'Guest'),
            'customer_email' => $order->user->email ?? 'N/A',
            'customer_phone' => collect($billingAddress)->get('phone') ?? 'N/A',
            'customer_address' => $billingAddress,
            'shipping_address' => $shippingAddress,
            'order_items' => $order->items,
            'subtotal' => $order->subtotal,
            'discount_amount' => $order->discount,
            'coupon_code' => $order->couponUsage && $order->couponUsage->coupon ? $order->couponUsage->coupon->coupon_code : null,
            'coupon_discount' => $order->couponUsage ? $order->couponUsage->discount_amount : 0,
            'shipping_amount' => $order->shipping,
            'tax_amount' => $order->tax,
            'cgst' => $order->cgst ?? 0,
            'sgst' => $order->sgst ?? 0,
            'igst' => $order->igst ?? 0,
            'grand_total' => $order->total,
        ];

        $pdf = PDF::loadView('invoices.order_invoice', $data);
        return $pdf->download('Invoice_' . $order->order_number . '.pdf');
    }
}
