<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService {
    /**
     * Log a sensitive action.
     */
    public static function log(string $action, $model = null, array $oldValues = null, array $newValues = null, $branchId = null) {
        return AuditLog::create([
            'branch_id' => $branchId ?? Auth::user()?->branch_id,
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $model ? get_class($model) : null,
            'entity_id' => $model?->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
