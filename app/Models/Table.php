<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Table extends Model {
    use SoftDeletes, BranchScoped;

    protected $fillable = ['branch_id', 'floor_id', 'name', 'slug', 'capacity', 'status', 'last_occupied_at', 'is_active'];

    protected $casts = [
        'last_occupied_at' => 'datetime'
    ];

    public function floor() {
        return $this->belongsTo(Floor::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
