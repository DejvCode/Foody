<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\AdminMenuController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use App\Http\Controllers\PaymentController;

// Public routes
Route::get('/menu', [MenuItemController::class, 'index']);
Route::get('/tables', [TableController::class, 'index']);
Route::get('/admin/stats', [StatsController::class, 'index']);
Route::post('/payments/create-intent', [PaymentController::class, 'createPaymentIntent']);
Route::post('/payments/confirm', [PaymentController::class, 'confirmPayment']);

// Order routes (public - zákazník nemusí byť prihlásený)
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{id}', [OrderController::class, 'show']);

// Auth routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes (všetci prihlásení)
Route::middleware('auth:sanctum')->group(function () {
Route::post('/auth/logout', [AuthController::class, 'logout']);    Route::get('/auth/me', [AuthController::class, 'me']);
Route::get('/loyalty', [LoyaltyController::class, 'dashboard']);
Route::post('/loyalty/redeem', [LoyaltyController::class, 'redeemMilestone']);
Route::put('/profile', [ProfileController::class, 'update']);
Route::put('/profile/password', [ProfileController::class, 'changePassword']);
Route::delete('/profile', [ProfileController::class, 'destroy']);

Route::post('/orders/{id}/request-bill', [OrderController::class, 'requestBill']);
Route::patch('/orders/{id}/mark-paid', [OrderController::class, 'markPaid']);

    // Employee + Admin
Route::get('/orders', [OrderController::class, 'index']);
Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);
Route::get('/my-orders', [OrderController::class, 'myOrders']);
Route::delete('/orders/{orderId}/items/{itemId}', [OrderController::class, 'cancelItem']);
Route::patch('/orders/{orderId}/discount', [OrderController::class, 'applyDiscount']);
Route::patch('/orders/{orderId}/items/{itemId}/discount', [OrderController::class, 'applyItemDiscount']);

    // Admin only
Route::get('/admin/menu', [AdminMenuController::class, 'index']);
Route::post('/admin/menu', [AdminMenuController::class, 'store']);
Route::put('/admin/menu/{id}', [AdminMenuController::class, 'update']);
Route::delete('/admin/menu/{id}', [AdminMenuController::class, 'destroy']);
Route::patch('/admin/menu/{id}/toggle', [AdminMenuController::class, 'toggleAvailable']);
Route::get('/admin/employees', [AuthController::class, 'getEmployees']);
Route::post('/admin/employees', [AuthController::class, 'createEmployee']);
Route::delete('/admin/employees/{id}', [AuthController::class, 'deleteEmployee']);
Route::patch('/admin/employees/{id}/role', [AuthController::class, 'changeRole']);
});

Route::post('/auth/forgot-password', function (Request $request) {
    $request->validate(['email' => 'required|email']);

    $user = \App\Models\User::where('email', $request->email)->first();

    if (!$user) {
        return response()->json(['message' => 'Email not found'], 404);
    }

    $token = \Illuminate\Support\Str::random(64);

    \Illuminate\Support\Facades\DB::table('password_reset_tokens')->updateOrInsert(
        ['email' => $request->email],
        ['token' => bcrypt($token), 'created_at' => now()]
    );

    $resetUrl = "http://127.0.0.1:8000/reset-password?token={$token}&email={$request->email}";

    \Illuminate\Support\Facades\Mail::raw(
        "Click this link to reset your password:\n\n{$resetUrl}",
        function ($message) use ($request) {
            $message->to($request->email)
                    ->subject('Reset your Foody password');
        }
    );

    return response()->json(['message' => 'Reset link sent']);
});

Route::post('/auth/reset-password', function (Request $request) {
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:6',
    ]);

    $record = \Illuminate\Support\Facades\DB::table('password_reset_tokens')
        ->where('email', $request->email)
        ->first();

    if (!$record || !\Illuminate\Support\Facades\Hash::check($request->token, $record->token)) {
        return response()->json(['message' => 'Invalid or expired token'], 400);
    }

    $user = \App\Models\User::where('email', $request->email)->first();
    $user->update(['password' => bcrypt($request->password)]);

    \Illuminate\Support\Facades\DB::table('password_reset_tokens')
        ->where('email', $request->email)
        ->delete();

    return response()->json(['message' => 'Password reset successfully']);
});