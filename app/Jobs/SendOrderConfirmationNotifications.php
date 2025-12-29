<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendOrderConfirmationNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [10, 30, 60]; // Retry delays

    protected Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order->load('products', 'user');
    }

    public function handle(): void
    {
        
        Notification::create([
            'user_id' => $this->order->user_id,
            'type' => 'order_created',
            'data' => [
                'order_id' => $this->order->id,
                'total' => $this->order->total,
                'status' => $this->order->status,
                'products' => $this->order->products->map(function ($product) {
                    return [
                        'name' => $product->name,
                        'quantity' => $product->pivot->quantity,
                        'price' => $product->pivot->price,
                    ];
                })->toArray(),
            ],
            'is_read' => false,
        ]);

        // Simulate email send
        Log::info('Email sent for order #' . $this->order->id . ' to user ' . $this->order->user_id);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Order notification failed for order #' . $this->order->id, [
            'exception' => $exception->getMessage()
        ]);
    }
}