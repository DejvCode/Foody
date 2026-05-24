<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\UserCoupon;
use App\Models\Milestone;
use App\Models\UserMilestone;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LoyaltyController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        // Načítaj alebo vygeneruj osobné milestony pre usera
        $userMilestones = $this->getUserMilestones($user);

        $myCoupons = UserCoupon::with('coupon')
            ->where('user_id', $user->id)
            ->where('is_used', false)
            ->get();

        $nextMilestone = collect($userMilestones)->first(fn($m) => $user->points < $m['points_required']);

        return response()->json([
            'points' => $user->points,
            'total_points_earned' => $user->total_points_earned,
            'milestones' => $userMilestones,
            'next_milestone' => $nextMilestone,
            'my_coupons' => $myCoupons,
        ]);
    }

    public function redeemMilestone(Request $request)
    {
        $request->validate([
            'points_cost' => 'required|integer|min:1',
        ]);

        $user = $request->user();
        $pointsCost = $request->points_cost;

        if ($user->points < $pointsCost) {
            return response()->json(['message' => 'Not enough points'], 400);
        }

        // Vygeneruj kupon podľa cost a total earned
        $coupon = $this->generateCoupon($user->total_points_earned, $pointsCost);

        UserCoupon::create([
            'user_id' => $user->id,
            'coupon_id' => $coupon->id,
            'milestone_id' => null,
            'is_used' => false,
        ]);

        // Odpočítaj body
        $user->decrement('points', $pointsCost);

        return response()->json([
            'message' => 'Reward claimed!',
            'coupon' => $coupon
        ]);
    }

    private function getUserMilestones($user)
    {
        $points = $user->points;
        $totalEarned = $user->total_points_earned;

        // Definuj úrovne milestones
        $levels = [
            ['points_required' => 50,  'tier' => 'bronze'],
            ['points_required' => 100, 'tier' => 'silver'],
            ['points_required' => 250, 'tier' => 'gold'],
            ['points_required' => 500, 'tier' => 'diamond'],
        ];

        $milestones = [];

        foreach ($levels as $level) {
            $reward = $this->getRandomRewardPreview($totalEarned, $level['points_required'], $level['tier']);
            $milestones[] = [
                'points_required' => $level['points_required'],
                'tier' => $level['tier'],
                'icon' => $this->getTierIcon($level['tier']),
                'name' => $this->getTierName($level['tier']),
                'description' => $reward['description'],
                'can_claim' => $points >= $level['points_required'],
            ];
        }

        return $milestones;
    }

    private function getRandomRewardPreview($totalEarned, $pointsCost, $tier)
    {
        $pool = $this->getRewardPool($totalEarned, $pointsCost);
        return $pool[array_rand($pool)];
    }

    private function generateCoupon($totalEarned, $pointsCost)
    {
        $pool = $this->getRewardPool($totalEarned, $pointsCost);
        $selected = $pool[array_rand($pool)];
        $code = strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));

        return Coupon::create([
            'code' => $code,
            'description' => $selected['description'],
            'type' => $selected['type'],
            'value' => $selected['value'],
            'points_required' => 0,
            'is_active' => true,
            'expires_at' => now()->addDays(30),
        ]);
    }

    private function getRewardPool($totalEarned, $pointsCost)
    {
        // Pool závisí od ceny milestone aj total earned
        if ($pointsCost >= 500 || $totalEarned >= 500) {
            return [
                ['description' => '25% off your next order 🔥', 'type' => 'percentage', 'value' => 25],
                ['description' => '€10 off your next order 💎', 'type' => 'fixed', 'value' => 10],
                ['description' => 'Free meal on us! 🍕',        'type' => 'fixed', 'value' => 12],
                ['description' => '20% off everything 👑',      'type' => 'percentage', 'value' => 20],
            ];
        } elseif ($pointsCost >= 250 || $totalEarned >= 250) {
            return [
                ['description' => '20% off your next order 🥇', 'type' => 'percentage', 'value' => 20],
                ['description' => 'Free drink with any meal 🥤', 'type' => 'fixed', 'value' => 3.49],
                ['description' => '15% off your next order ⭐',  'type' => 'percentage', 'value' => 15],
                ['description' => '€5 off your next order 💫',   'type' => 'fixed', 'value' => 5],
            ];
        } elseif ($pointsCost >= 100 || $totalEarned >= 100) {
            return [
                ['description' => '15% off your next order 🥈', 'type' => 'percentage', 'value' => 15],
                ['description' => '10% off your next order ✨',  'type' => 'percentage', 'value' => 10],
                ['description' => '€3 off your next order 🎁',   'type' => 'fixed', 'value' => 3],
                ['description' => 'Free side dish 🍟',           'type' => 'fixed', 'value' => 3.49],
            ];
        } else {
            return [
                ['description' => '5% off your next order 🥉',  'type' => 'percentage', 'value' => 5],
                ['description' => '8% off your next order 🎉',   'type' => 'percentage', 'value' => 8],
                ['description' => '€2 off your next order 🎁',   'type' => 'fixed', 'value' => 2],
            ];
        }
    }

    private function getTierIcon($tier)
    {
        return match($tier) {
            'bronze'  => '🥉',
            'silver'  => '🥈',
            'gold'    => '🥇',
            'diamond' => '💎',
            default   => '🎁',
        };
    }

    private function getTierName($tier)
    {
        return match($tier) {
            'bronze'  => 'Bronze Reward',
            'silver'  => 'Silver Reward',
            'gold'    => 'Gold Reward',
            'diamond' => 'Diamond Reward',
            default   => 'Reward',
        };
    }
}