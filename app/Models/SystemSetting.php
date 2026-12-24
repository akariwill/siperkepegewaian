<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'label', 'group'];
    public static function valueOf(string $key, mixed $default = null): mixed { return static::query()->where('key', $key)->value('value') ?? $default; }
}
