<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class PaymentController extends Controller
{
    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::findOrFail($request->order_id);

        Stripe::setApiKey(config('services.stripe.secret'));

        $paymentIntent = PaymentIntent::create([
            'amount' => (int) round($order->total * 100), // Stripe používa centy
            'currency' => 'eur',
            'metadata' => [
                'order_id' => $order->id,
                'table_id' => $order->table_id,
            ],
        ]);

        return response()->json([
            'client_secret' => $paymentIntent->client_secret,
            'amount' => $order->total,
        ]);
    }

    public function confirmPayment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'payment_intent_id' => 'required|string',
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));

        $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

        if ($paymentIntent->status === 'succeeded') {
            $order = Order::findOrFail($request->order_id);
            $order->update([
                'payment_status' => 'paid',
                'payment_method' => 'online',
                'status' => 'delivered',
            ]);

            return response()->json(['message' => 'Payment confirmed!']);
        }

        return response()->json(['message' => 'Payment not completed'], 400);
    }
}