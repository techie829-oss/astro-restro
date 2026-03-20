<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model {
    protected $fillable = ['order_id', 'gateway', 'event', 'payload'];

    protected $casts = [
        'payload' => 'array'
    ];

    public function order() {
        return $this->belongsTo(Order::class);
    }
}
