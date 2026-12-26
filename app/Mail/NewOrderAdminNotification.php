<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewOrderAdminNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $storeName = 'NUTRITION SHOP',
    ) {
        $this->order->loadMissing('items');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🛒 طلب جديد #{$this->order->order_number} — {$this->order->customer_name} ({$this->order->governorate}) | {$this->storeName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-order-admin',
            with: [
                'order' => $this->order,
                'storeName' => $this->storeName,
                'appUrl' => rtrim((string) config('app.url', ''), '/'),
            ],
        );
    }
}
