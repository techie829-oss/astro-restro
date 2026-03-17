<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBranchSetting extends Model {
    protected $fillable = ['product_id', 'branch_id', 'price', 'is_available'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean'
    ];

    public function product() {
        return $this->belongsTo(Product::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
