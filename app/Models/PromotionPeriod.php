<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionPeriod extends Model
{
    protected $fillable = ['month_number', 'name', 'is_active'];
    protected function casts(): array { return ['month_number' => 'integer', 'is_active' => 'boolean']; }
}
