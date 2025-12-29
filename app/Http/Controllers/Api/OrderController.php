<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrdersRequest;
use App\Jobs\SendOrderConfirmationNotifications;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(StoreOrdersRequest $request)
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($validated) {
            $order = Order::create([
                'user_id' => $validated['user_id'],
                'status' => 'confirmed',
                'total' => 0,
            ]);

            $total = 0;

            foreach ($validated['products'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                $order->products()->attach($product->id, [
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                ]);

                $total += $item['quantity'] * $product->price;
            }

            $order->update(['total' => $total]);

            // Eager load products to avoid N+1
            $order->load('products');

            // Dispatch queued job
            SendOrderConfirmationNotifications::dispatch($order);

            return response()->json([
                'message' => 'Order created successfully',
                'order' => $order
            ], 201);
        });
    }

    // Bonus: List user orders
    public function index($userId)
    {
        $orders = Order::with('products')->where('user_id', $userId)->get();

        return response()->json($orders);
    }
}