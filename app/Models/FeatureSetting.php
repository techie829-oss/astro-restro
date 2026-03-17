<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureSetting extends Model {
    protected $fillable = ['key', 'label', 'is_enabled', 'description'];

    protected $casts = [
        'is_enabled' => 'boolean'
    ];
}
