<?php

namespace App\Services;

use App\Models\FeatureSetting;
use Illuminate\Support\Facades\Cache;

class FeatureManager {
    /**
     * Check if a feature is enabled.
     * Uses high-performance caching.
     */
    public function isEnabled(string $key): bool {
        return Cache::rememberForever("feature_{$key}", function () use ($key) {
            return (bool) optional(FeatureSetting::where('key', $key)->first())->is_enabled;
        });
    }

    /**
     * Toggle a feature status and clear cache.
     */
    public function toggle(string $key, bool $status): void {
        FeatureSetting::where('key', $key)->update(['is_enabled' => $status]);
        Cache::forget("feature_{$key}");
    }
}
