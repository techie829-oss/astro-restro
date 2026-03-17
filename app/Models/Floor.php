<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Floor extends Model {
    use SoftDeletes, BranchScoped;

    protected $fillable = ['branch_id', 'name', 'slug', 'is_active'];

    public function tables() {
        return $this->hasMany(Table::class);
    }

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
