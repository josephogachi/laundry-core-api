<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PricingRule;
use App\Models\User;
use App\Models\Customer;
use App\Services\WhatsAppService;
use App\Notifications\NewOrderNotification;
use App\Notifications\AdminNewOrderAlert; // 1. Added the instant email notification class
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class OrderController extends Controller
{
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
        // 1. Validated against the Next.js Customer Portal payload (Added Lat & Lng)
        $request->validate([
            'collection_time' => 'required|date',
            'delivery_address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'items' => 'required|array|min:1',
            'items.*.pricing_rule_id' => 'required|exists:pricing_rules,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        // 2. SERVER-SIDE GEOFENCING VALIDATION
        $shopLat = -1.4706; // Kitengela exact latitude
        $shopLng = 36.9660; // Kitengela exact longitude
        $maxRadiusKm = 8.0; // 8km max distance

        // Calculate distance using Haversine formula
        $latFrom = deg2rad($shopLat);
        $lonFrom = deg2rad($shopLng);
        $latTo = deg2rad($request->latitude);
        $lonTo = deg2rad($request->longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        $distanceKm = $angle * 6371; // Earth's radius in km

        // Reject if outside Kitengela
        if ($distanceKm > $maxRadiusKm) {
            return response()->json([
                'message' => 'Pickup location is outside our Kitengela service zone (' . round($distanceKm, 1) . ' km away).'
            ], 422);
        }

        // 3. Process the Order if inside the zone
        try {
            DB::beginTransaction();

            $customer = $request->user();
            $totalAmount = 0;
            $orderItemsData = [];

            foreach ($request->items as $item) {
                $pricing = PricingRule::findOrFail($item['pricing_rule_id']);
                
                // Always calculate price on the backend for security
                $subtotal = $pricing->price * $item['quantity'];
                $totalAmount += $subtotal;

                $orderItemsData[] = [
                    'pricing_rule_id' => $pricing->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $pricing->price,
                    'subtotal' => $subtotal,
                ];
            }

            // Create the order with tracking barcode and mapped address (including distance)
            $order = Order::create([
                'order_number' => 'ORD-' . strtoupper(Str::random(6)),
                'tracking_barcode' => 'BAR-' . time() . rand(10,99),
                'customer_id' => $customer->id,
                'branch_id' => 1, // Default branch for online orders
                'status' => 'received',
                'payment_status' => 'unpaid',
                'total_amount' => $totalAmount,
                'discount' => 0, // Loyalty discounts can be applied at physical POS upon payment
                'collection_time' => $request->collection_time,
                'special_instructions' => 'Distance: ' . round($distanceKm, 1) . 'km. Address: ' . $request->delivery_address,
            ]);

            $order->items()->createMany($orderItemsData);
            $order->load(['items.pricingRule.serviceType', 'branch']);

            DB::commit();

            // ==========================================
            // 🔔 SEND NOTIFICATIONS TO ADMINS & STAFF
            // ==========================================
            
            // A. Send in-app database notifications to assigned staff
            $usersToNotify = User::where(function ($query) use ($order) {
                $query->where('branch_id', $order->branch_id)
                      ->whereIn('role', ['admin', 'frontdesk', 'staff']);
            })->orWhere('role', 'super_admin')->get();

            if ($usersToNotify->isNotEmpty()) {
                Notification::send($usersToNotify, new NewOrderNotification($order));
            }

            // B. Send instant email alert to the info inbox so action can be taken immediately
            Notification::route('mail', 'info@freshmarkdrycleaners.co.ke')
                ->notify(new AdminNewOrderAlert($order));
                
            // ==========================================

            return response()->json([
                'message' => 'Online order placed successfully',
                'order' => $order
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to place order.', 
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request)
    {
        $orders = Order::with(['customer', 'items.pricingRule.serviceType'])
            ->where('branch_id', $request->user()->branch_id ?? 1)
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function lookupCustomer(Request $request)
    {
        $request->validate(['phone' => 'required|string']);
        
        $customer = Customer::where('phone', $request->phone)->first();

        if ($customer) {
            return response()->json([
                'exists' => true,
                'name' => $customer->name,
                'loyalty_balance' => $customer->loyalty_balance,
                'referral_code' => $customer->referral_code
            ]);
        }
        return response()->json(['exists' => false]);
    }

    public function storePOSOrder(Request $request)
    {
        $request->validate([
            'customer_name'  => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'payment_method' => 'required|in:cash,mpesa,card',
            'friend_referral_code' => 'nullable|string', 
            'use_loyalty_balance'  => 'boolean',
            'collection_time' => 'nullable|date',
            'items'          => 'required|array|min:1',
            'items.*.pricing_rule_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $customer = Customer::where('phone', $request->customer_phone)->first();

            if (!$customer) {
                $customer = Customer::create([
                    'name' => $request->customer_name,
                    'phone' => $request->customer_phone,
                    'password' => Hash::make(Str::random(12)),
                    'referral_code' => strtoupper(Str::random(6)), 
                    'loyalty_balance' => 0,
                ]);

                if ($request->friend_referral_code) {
                    $referrer = Customer::where('referral_code', $request->friend_referral_code)->first();
                    if ($referrer) {
                        $referrer->increment('loyalty_balance', 200);
                    }
                }
            }

            $subtotal = 0;
            $orderItemsData = [];
            
            foreach ($request->items as $item) {
                $pricingRule = PricingRule::find($item['pricing_rule_id']);
                if ($pricingRule) {
                    $itemTotal = $pricingRule->price * $item['quantity'];
                    $subtotal += $itemTotal;

                    $orderItemsData[] = [
                        'pricing_rule_id' => $pricingRule->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $pricingRule->price,
                        'subtotal' => $itemTotal,
                    ];
                }
            }

            $discount = 0;
            if ($request->use_loyalty_balance && $customer->loyalty_balance > 0) {
                $discount = min($subtotal, $customer->loyalty_balance);
                $customer->decrement('loyalty_balance', $discount);
            }

            $totalAmount = max(0, $subtotal - $discount);
            $paymentStatus = ($request->payment_method === 'mpesa') ? 'unpaid' : 'paid';

            $order = Order::create([
                'order_number'    => 'ORD-' . strtoupper(Str::random(6)),
                'customer_id'     => $customer->id, 
                'branch_id'       => $request->user()->branch_id ?? 1, 
                'total_amount'    => $totalAmount,
                'discount'        => $discount,
                'payment_method'  => $request->payment_method,
                'payment_status'  => $paymentStatus,
                'status'          => 'received',
                'collection_time' => $request->collection_time ?? now()->addDays(2),
                'tracking_barcode'=> 'BAR-' . time() . rand(10,99),
            ]);

            $order->items()->createMany($orderItemsData);

            DB::commit();

            return response()->json([
                'message' => 'Order created successfully',
                'order'   => $order->load(['customer', 'items.pricingRule.serviceType']) 
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create order.', 'error' => $e->getMessage()], 500);
        }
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