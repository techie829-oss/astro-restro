<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BranchScoped {
    public static function bootBranchScoped(): void {
        // Apply global scope only if user is logged in and NOT a super admin
        if (Auth::check() && !Auth::user()->hasRole('super_admin')) {
            static::addGlobalScope('branch_id', function (Builder $builder) {
                $builder->where('branch_id', Auth::user()->branch_id);
            });
        }
        
        // Auto-assign branch_id on creation
        static::creating(function ($model) {
            if (Auth::check() && !isset($model->branch_id)) {
                $model->branch_id = Auth::user()->branch_id;
            }
        });
    }
}
