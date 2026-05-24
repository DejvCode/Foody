<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Coupon;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            ['code' => 'WELCOME10',  'description' => '10% off your first order',      'type' => 'percentage', 'value' => 10,  'points_required' => 0],
            ['code' => 'BURGER+',    'description' => 'Burger + Drink combo 15% off',  'type' => 'percentage', 'value' => 15,  'points_required' => 0],
            ['code' => 'FREEDRINK',  'description' => 'Free drink with any meal',      'type' => 'fixed',      'value' => 3.49, 'points_required' => 150],
            ['code' => 'LOYAL500',   'description' => '€10 off for loyal customers',   'type' => 'fixed',      'value' => 10,  'points_required' => 500],
        ];

        foreach ($coupons as $c) {
            Coupon::create([...$c, 'is_active' => true]);
        }
    }
}