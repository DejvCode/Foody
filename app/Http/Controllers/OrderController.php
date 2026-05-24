<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('orderItems.menuItem')
            ->orderByRaw("FIELD(status, 'pending', 'preparing', 'ready', 'delivered')")
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($orders);
    }

    public function store(Request $request)
    {
        $request->validate([
            'table_id' => 'required|integer',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:menu_items,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $total = 0;
        foreach ($request->items as $item) {
            $menuItem = \App\Models\MenuItem::find($item['id']);
            $total += $menuItem->price * $item['quantity'];
        }

        $order = Order::create([
            'table_id' => $request->table_id,
            'status' => 'pending',
            'total' => $total,
            'user_id' => auth('sanctum')->id(),
        ]);

        foreach ($request->items as $item) {
            $menuItem = \App\Models\MenuItem::find($item['id']);
            $order->orderItems()->create([
                'menu_item_id' => $menuItem->id,
                'quantity' => $item['quantity'],
                'price' => $menuItem->price,
            ]);
        }

        // Pridaj body ak je user prihlásený
        if ($user = auth('sanctum')->user()) {
            $pointsEarned = (int) floor($total);
            $user->increment('points', $pointsEarned);
            $user->increment('total_points_earned', $pointsEarned);
        }

        return response()->json([
            'message' => 'Order placed successfully!',
            'order_id' => $order->id,
        ], 201);
    }

    public function show($id)
    {
        $order = Order::with('orderItems.menuItem')->findOrFail($id);
        return response()->json($order);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,preparing,ready,delivered',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        return response()->json($order);
    }

    public function myOrders(Request $request)
    {
        $orders = Order::with('orderItems.menuItem')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function cancelItem($orderId, $itemId)
    {
        $order = Order::with('orderItems')->findOrFail($orderId);
        $item = $order->orderItems()->findOrFail($itemId);

        $order->decrement('total', $item->price * $item->quantity);
        $item->delete();

        // Ak nemá žiadne items, vymaž celú objednávku
        if ($order->orderItems()->count() === 0) {
            $order->delete();
        }

        return response()->json(['message' => 'Item cancelled']);
    }

    public function applyDiscount(Request $request, $orderId)
    {
        $request->validate([
            'type' => 'required|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
        ]);

        $order = Order::findOrFail($orderId);

        if ($request->type === 'percentage') {
            $discount = $order->total * ($request->value / 100);
        } else {
            $discount = $request->value;
        }

        $newTotal = max(0, $order->total - $discount);
        $order->update(['total' => round($newTotal, 2)]);

        return response()->json($order);
    }

    public function applyItemDiscount(Request $request, $orderId, $itemId)
    {
        $request->validate([
            'value' => 'required|numeric|min:0|max:100',
        ]);

        $order = Order::with('orderItems')->findOrFail($orderId);
        $item = $order->orderItems()->findOrFail($itemId);

        $originalPrice = $item->price * $item->quantity;
        $discount = $originalPrice * ($request->value / 100);
        $newItemTotal = $originalPrice - $discount;

        // Uprav cenu itemu
        $item->update(['price' => round($newItemTotal / $item->quantity, 2)]);

        // Prepočítaj total objednávky
        $newTotal = $order->orderItems()->get()->sum(fn($i) => $i->price * $i->quantity);
        $order->update(['total' => round($newTotal, 2)]);

        return response()->json(['message' => 'Discount applied']);
    }

    public function requestBill(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $order->update(['payment_status' => 'requested']);
        return response()->json(['message' => 'Bill requested']);
    }

    public function markPaid(Request $request, $id)
    {
        $request->validate([
            'payment_method' => 'required|in:cash,card,online',
        ]);

        $order = Order::findOrFail($id);
        $order->update([
            'payment_status' => 'paid',
            'payment_method' => $request->payment_method,
            'status' => 'delivered',
        ]);

        return response()->json(['message' => 'Order marked as paid']);
    }
}