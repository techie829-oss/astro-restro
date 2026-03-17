<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;

class InventoryTransaction extends Model {
    use BranchScoped;

    protected $fillable = ['branch_id', 'inventory_item_id', 'user_id', 'type', 'quantity', 'reason'];

    public function item() {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
