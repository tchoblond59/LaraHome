<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Plugin extends Model
{
    protected $fillable = ['composer_name', 'enable', 'settings'];

    protected $casts = ['enable' => 'boolean', 'settings' => 'array'];

    public static function isEnabled(string $package): bool
    {
        return ! self::where('composer_name', $package)->where('enable', false)->exists();
    }
}
