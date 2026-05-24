<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserCoupon extends Model
{
    protected $fillable = [
        'user_id', 'coupon_id', 'milestone_id', 'is_used', 'used_at'
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}