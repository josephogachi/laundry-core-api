<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PricingRule;
use App\Models\Customer;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class OrderController extends Controller
{
    // --- CUSTOMER PORTAL METHODS ---

    public function customerOrders(Request $request)
    {
        $orders = Order::with(['items.pricingRule.serviceType', 'branch'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function storeOnlineOrder(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'special_instructions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.pricing_rule_id' => 'required|exists:pricing_rules,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $customer = $request->user();
        $totalAmount = 0;
        $orderItemsData = [];

        foreach ($request->items as $item) {
            $pricing = PricingRule::findOrFail($item['pricing_rule_id']);
            $subtotal = $pricing->price * $item['quantity'];
            $totalAmount += $subtotal;

            $orderItemsData[] = [
                'pricing_rule_id' => $pricing->id,
                'quantity' => $item['quantity'],
                'unit_price' => $pricing->price,
                'subtotal' => $subtotal,
            ];
        }

        $order = Order::create([
            'order_number' => 'ORD-' . strtoupper(Str::random(8)),
            'customer_id' => $customer->id,
            'branch_id' => $request->branch_id,
            'status' => 'received',
            'payment_status' => 'unpaid',
            'total_amount' => $totalAmount,
            'special_instructions' => $request->special_instructions,
        ]);

        $order->items()->createMany($orderItemsData);
        $order->load(['items.pricingRule.serviceType', 'branch']);

        return response()->json([
            'message' => 'Order placed successfully',
            'order' => $order
        ], 201);
    }

    public function index(Request $request)
{
    // Fetch all active orders (ignoring delivered/cancelled)
    $orders = Order::with(['customer', 'items.pricingRule.serviceType'])
        ->where('branch_id', $request->user()->branch_id)
        ->whereNotIn('status', ['delivered', 'cancelled'])
        ->latest()
        ->get();

    return response()->json($orders);
}

    // --- STAFF POS METHODS ---

    public function storePOSOrder(Request $request)
    {
        $request->validate([
            'customer_phone' => 'required|string',
            'customer_name' => 'required_without:customer_id|string', 
            'payment_status' => 'required|in:unpaid,partial,paid',
            'special_instructions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.pricing_rule_id' => 'required|exists:pricing_rules,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $staff = $request->user();

        $customer = Customer::firstOrCreate(
            ['phone' => $request->customer_phone],
            [
                'name' => $request->customer_name ?? 'Walk-in Customer',
                'branch_id' => $staff->branch_id,
                'password' => Hash::make($request->customer_phone) 
            ]
        );

        $totalAmount = 0;
        $orderItemsData = [];

        foreach ($request->items as $item) {
            $pricing = PricingRule::findOrFail($item['pricing_rule_id']);
            $subtotal = $pricing->price * $item['quantity'];
            $totalAmount += $subtotal;

            $orderItemsData[] = [
                'pricing_rule_id' => $pricing->id,
                'quantity' => $item['quantity'],
                'unit_price' => $pricing->price,
                'subtotal' => $subtotal,
            ];
        }

        $orderNumber = 'POS-' . strtoupper(Str::random(8));
        $trackingBarcode = $orderNumber . '-' . time(); 

        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_id' => $customer->id,
            'branch_id' => $staff->branch_id, 
            'status' => 'received',
            'payment_status' => $request->payment_status,
            'total_amount' => $totalAmount,
            'special_instructions' => $request->special_instructions,
            'tracking_barcode' => $trackingBarcode,
        ]);

        $order->items()->createMany($orderItemsData);
        $order->load(['items.pricingRule.serviceType', 'customer', 'branch']);

        return response()->json([
            'message' => 'POS Order created successfully',
            'order' => $order
        ], 201);
    }

    public function scanBarcode($barcode)
    {
        $order = Order::with(['items.pricingRule.serviceType', 'customer', 'branch'])
            ->where('tracking_barcode', $barcode)
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Order not found for this barcode'], 404);
        }

        return response()->json($order);
    }

    public function updateStatus(Request $request, $id, WhatsAppService $whatsAppService)
    {
        $request->validate([
            'status' => 'required|in:received,washing,drying,ironing,ready,delivered,cancelled'
        ]);

        $order = Order::with('customer')->findOrFail($id);
        $order->update([
            'status' => $request->status
        ]);

        // Trigger WhatsApp Notification for specific statuses
        if (in_array($request->status, ['ready', 'delivered']) && $order->customer->phone) {
            
            $message = "";
            if ($request->status === 'ready') {
                $message = "Hello {$order->customer->name}, your laundry order {$order->order_number} is ready for pickup/delivery! Amount due: KES {$order->total_amount}. Thank you!";
            } elseif ($request->status === 'delivered') {
                $message = "Hello {$order->customer->name}, your laundry order {$order->order_number} has been delivered/picked up. Thank you for choosing us!";
            }

            $whatsAppService->sendMessage($order->customer->phone, $message);
        }

        return response()->json([
            'message' => 'Order status updated to ' . $order->status,
            'order' => $order
        ]);
    }
}