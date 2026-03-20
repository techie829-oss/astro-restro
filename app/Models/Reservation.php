<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model {
    use SoftDeletes, BranchScoped;

    protected $fillable = [
        'branch_id', 'table_id', 'customer_name', 'customer_phone', 
        'customer_email', 'guests', 'reservation_time', 'notes', 'status'
    ];

    protected $casts = [
        'reservation_time' => 'datetime'
    ];

    public function table() {
        return $this->belongsTo(Table::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
