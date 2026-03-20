<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model {
    use SoftDeletes, BranchScoped;

    protected $fillable = [
        'branch_id', 'user_id', 'table_id', 'order_number', 'order_type', 
        'status', 'total_amount', 'tax_amount', 'discount_amount', 
        'payable_amount', 'payment_status', 'payment_method', 
        'payment_gateway', 'gateway_order_id', 'gateway_payment_id', 'gateway_response',
        'notes'
    ];

    public function items() {
        return $this->hasMany(OrderItem::class);
    }

    public function table() {
        return $this->belongsTo(Table::class);
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }

    public function paymentLogs() {
        return $this->hasMany(PaymentLog::class);
    }

    // Static helper to generate Order Number (e.g., ORD-2026-0001)
    public static function generateOrderNumber() {
        $lastOrder = self::orderBy('id', 'desc')->withoutGlobalScopes()->first();
        $nextId = $lastOrder ? $lastOrder->id + 1 : 1;
        return 'ORD-' . date('Y') . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
    }
}
