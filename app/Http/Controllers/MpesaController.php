<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MpesaService;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    // Trigger the STK Push prompt on the customer's phone
    public function initiatePayment(Request $request, MpesaService $mpesaService)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'phone' => 'required|string',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->payment_status === 'paid') {
            return response()->json(['message' => 'Order is already paid.'], 400);
        }

        $response = $mpesaService->initiateStkPush($request->phone, $order->total_amount, $order->order_number);

        if (isset($response['ResponseCode']) && $response['ResponseCode'] == '0') {
            // Log the pending payment
            Payment::create([
                'order_id' => $order->id,
                'amount' => $order->total_amount,
                'phone' => $request->phone,
                'merchant_request_id' => $response['MerchantRequestID'],
                'checkout_request_id' => $response['CheckoutRequestID'],
                'status' => 'pending',
            ]);

            return response()->json([
                'message' => 'M-Pesa payment prompt sent successfully to ' . $request->phone,
                'checkout_request_id' => $response['CheckoutRequestID']
            ]);
        }

        return response()->json(['message' => 'Failed to initiate M-Pesa payment', 'error' => $response], 500);
    }

    // Safaricom Webhook Callback
    public function callback(Request $request)
    {
        Log::info('M-PESA Callback Received: ', $request->all());

        $stkCallback = $request->input('Body.stkCallback');

        if (!$stkCallback) {
            return response()->json(['message' => 'Invalid Callback'], 400);
        }

        $checkoutRequestId = $stkCallback['CheckoutRequestID'];
        $resultCode = $stkCallback['ResultCode'];
        $resultDesc = $stkCallback['ResultDesc'];

        $payment = Payment::where('checkout_request_id', $checkoutRequestId)->first();

        if (!$payment) {
            return response()->json(['message' => 'Payment record not found'], 404);
        }

        if ($resultCode == 0) {
            // Payment Success
            $callbackMetadata = $stkCallback['CallbackMetadata']['Item'];
            $receiptNumber = '';

            foreach ($callbackMetadata as $item) {
                if ($item['Name'] == 'MpesaReceiptNumber') {
                    $receiptNumber = $item['Value'];
                }
            }

            $payment->update([
                'status' => 'completed',
                'mpesa_receipt_number' => $receiptNumber,
                'result_desc' => $resultDesc
            ]);

            // Update Order Status
            $payment->order->update(['payment_status' => 'paid']);

        } else {
            // Payment Failed or Cancelled
            $payment->update([
                'status' => 'failed',
                'result_desc' => $resultDesc
            ]);
        }

        return response()->json(['message' => 'Callback processed successfully']);
    }
}