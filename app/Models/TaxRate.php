<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model {
    protected $fillable = ['name', 'percentage', 'is_active'];

    protected $casts = [
        'percentage' => 'float',
        'is_active' => 'boolean'
    ];
}
