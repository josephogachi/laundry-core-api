<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $order;

    // Pass the order data into the notification
    public function __construct($order)
    {
        $this->order = $order;
    }

    // Determine delivery channels (Dashboard UI + Email)
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    // 1. The Email Layout
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('New Order Received - ' . $this->order->order_number)
                    ->greeting('Hello ' . $notifiable->name . ',')
                    ->line('A new laundry order has just been placed online.')
                    ->line('Order Number: ' . $this->order->order_number)
                    ->line('Total Amount: KES ' . number_format($this->order->total_amount, 2))
                    ->action('View Order Dashboard', url(env('FRONTEND_URL', 'http://localhost:3000') . '/admin/orders'))
                    ->line('Please log in to process this order.');
    }

    // 2. The Dashboard Database Array
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'New Online Order',
            'message' => 'Order ' . $this->order->order_number . ' was placed for KES ' . number_format($this->order->total_amount, 2),
            'order_id' => $this->order->id,
            'type' => 'order'
        ];
    }
}