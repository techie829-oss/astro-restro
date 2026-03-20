<?php

namespace App\Models;

use App\Traits\BranchScoped;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model {
    use SoftDeletes, BranchScoped;

    protected $fillable = ['branch_id', 'category', 'amount', 'date', 'reference_number', 'notes'];

    protected $casts = [
        'date' => 'date',
        'amount' => 'float'
    ];

    public function branch() {
        return $this->belongsTo(Branch::class);
    }
}
