<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Milestone extends Model
{
    protected $fillable = [
        'name',
        'description',
        'icon',
        'points_required',
        'reward_type',
        'reward_value',
        'is_active'
    ];
}
