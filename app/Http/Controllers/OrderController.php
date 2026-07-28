<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PricingRule;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class OrderController extends Controller
{
    // Fetch logged-in customer's orders
    public function customerOrders(Request $request)
    {
        $orders = Order::with(['items.pricingRule.serviceType', 'branch'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($orders);
    }

    // Place a new order online (Customer Portal)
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

    // Place a Walk-in Order (Staff POS)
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

        // 1. Find existing customer or create a new one on the fly
        $customer = Customer::firstOrCreate(
            ['phone' => $request->customer_phone],
            [
                'name' => $request->customer_name ?? 'Walk-in Customer',
                'branch_id' => $staff->branch_id,
                'password' => Hash::make($request->customer_phone) // Default password for walk-ins
            ]
        );

        $totalAmount = 0;
        $orderItemsData = [];

        // 2. Calculate pricing securely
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

        // 3. Create the POS Order
        $orderNumber = 'POS-' . strtoupper(Str::random(8));
        $trackingBarcode = $orderNumber . '-' . time(); // Basic unique barcode string for thermal printers

        $order = Order::create([
            'order_number' => $orderNumber,
            'customer_id' => $customer->id,
            'branch_id' => $staff->branch_id, // Automatically assign to the staff's branch
            'status' => 'received',
            'payment_status' => $request->payment_status,
            'total_amount' => $totalAmount,
            'special_instructions' => $request->special_instructions,
            'tracking_barcode' => $trackingBarcode,
        ]);

        // 4. Attach Items
        $order->items()->createMany($orderItemsData);

        // 5. Load data for the POS receipt printer
        $order->load(['items.pricingRule.serviceType', 'customer', 'branch']);

        return response()->json([
            'message' => 'POS Order created successfully',
            'order' => $order
        ], 201);
    }
}