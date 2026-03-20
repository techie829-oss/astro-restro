<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model {
    use SoftDeletes;

    protected $fillable = ['category_id', 'tax_rate_id', 'name', 'slug', 'description', 'image', 'base_price', 'is_veg', 'is_active'];

    public function category() {
        return $this->belongsTo(Category::class);
    }

    public function taxRate() {
        return $this->belongsTo(TaxRate::class);
    }

    public function branchSettings() {
        return $this->hasMany(ProductBranchSetting::class);
    }

    /**
     * Get price for a specific branch. Falls back to base_price.
     */
    public function getPriceForBranch($branchId) {
        $setting = $this->branchSettings()->where('branch_id', $branchId)->first();
        return $setting?->price ?? $this->base_price;
    }

    /**
     * Get tax rate for a specific branch. Falls back to global tax rate.
     */
    public function getTaxForBranch($branchId) {
        $setting = $this->branchSettings()->where('branch_id', $branchId)->first();
        return $setting?->taxRate ?? $this->taxRate;
    }
}
