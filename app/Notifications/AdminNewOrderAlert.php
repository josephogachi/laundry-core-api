<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AdminNewOrderAlert extends Notification
{
    use Queueable;

    public $order;

    // Pass the order details into the notification
    public function __construct($order)
    {
        $this->order = $order;
    }

    // Define that this notification should only be sent via email
    public function via($notifiable)
    {
        return ['mail'];
    }

    // Construct the actual email message
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('🚨 ACTION REQUIRED: New Order Received (' . $this->order->order_number . ')')
            ->greeting('Hello Team,')
            ->line('A new pickup request has just been submitted online.')
            
            // Customer Info Section
            ->line('👤 **CUSTOMER DETAILS:**')
            ->line('Name: ' . ($this->order->customer->name ?? 'N/A'))
            ->line('Phone: ' . ($this->order->customer->phone ?? 'N/A'))
            
            // Order Info Section
            ->line('📦 **ORDER DETAILS:**')
            ->line('Order Number: ' . $this->order->order_number)
            ->line('Estimated Total: KES ' . number_format($this->order->total_amount, 2))
            ->line('Scheduled Time: ' . $this->order->collection_time)
            ->line('Location/Instructions: ' . $this->order->special_instructions)
            
            ->action('View Order Dashboard', url('https://freshmarkdrycleaners.co.ke/login'))
            ->line('Please log in immediately to contact the customer and assign a rider.');
    }
}