<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model {
    use SoftDeletes, BranchScoped;

    protected $fillable = ['branch_id', 'name', 'unit', 'current_stock', 'low_stock_threshold'];

    protected $casts = [
        'current_stock' => 'float',
        'low_stock_threshold' => 'float'
    ];

    public function transactions() {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
