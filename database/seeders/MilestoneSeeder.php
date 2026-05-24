<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Milestone;

class MilestoneSeeder extends Seeder
{
    public function run(): void
    {
        $milestones = [
            ['name' => 'First Steps',    'description' => '5% off your next order',         'icon' => '🥉', 'points_required' => 50,   'reward_type' => 'percentage', 'reward_value' => 5],
            ['name' => 'Regular',        'description' => '10% off your next order',         'icon' => '🥈', 'points_required' => 100,  'reward_type' => 'percentage', 'reward_value' => 10],
            ['name' => 'VIP',            'description' => 'Free drink with your order',      'icon' => '🥇', 'points_required' => 250,  'reward_type' => 'fixed',      'reward_value' => 3.49],
            ['name' => 'Legend',         'description' => 'Free meal on us!',                'icon' => '💎', 'points_required' => 500,  'reward_type' => 'fixed',      'reward_value' => 10],
            ['name' => 'Superfan',       'description' => '20% off your next order',         'icon' => '🔥', 'points_required' => 750,  'reward_type' => 'percentage', 'reward_value' => 20],
            ['name' => 'Elite',          'description' => '€20 credit on your account',      'icon' => '👑', 'points_required' => 1000, 'reward_type' => 'fixed',      'reward_value' => 20],
        ];

        foreach ($milestones as $m) {
            Milestone::updateOrCreate(
                ['name' => $m['name']],
                [...$m, 'is_active' => true]
            );
        }
    }
}