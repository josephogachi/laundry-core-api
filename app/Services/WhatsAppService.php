<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function sendMessage($phone, $message)
    {
        $token = env('WHATSAPP_TOKEN');
        $phoneId = env('WHATSAPP_PHONE_ID');

        if (!$token || !$phoneId) {
            Log::warning('WhatsApp API credentials are not set.');
            return false;
        }

        // Clean the phone number (remove non-numeric characters)
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Format for Kenya (Convert 07xx to 2547xx)
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }

        $response = Http::withToken($token)->post("https://graph.facebook.com/v17.0/{$phoneId}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => [
                'body' => $message
            ]
        ]);

        if ($response->failed()) {
            Log::error('WhatsApp API Error: ' . $response->body());
            return false;
        }

        return true;
    }
}