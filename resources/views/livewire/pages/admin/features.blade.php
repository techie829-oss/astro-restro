<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\FeatureSetting;
use Illuminate\Support\Facades\Cache;

new #[Layout('layouts.app')] class extends Component {
    
    public function toggleFeature($id) {
        $feature = FeatureSetting::find($id);
        $feature->is_enabled = !$feature->is_enabled;
        $feature->save();

        // Clear cache for this feature
        Cache::forget("feature_{$feature->key}");

        $status = $feature->is_enabled ? 'Enabled' : 'Disabled';
        $this->dispatch('notify', ['message' => "{$feature->label} is now {$status}", 'type' => 'info']);
    }

    public function with() {
        return [
            'features' => FeatureSetting::all(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center text-center w-full">
        <div class="mx-auto">
            <h2 class="text-3xl font-black text-primary">System Feature Toggles</h2>
            <p class="opacity-50 font-bold uppercase text-xs mt-2 tracking-widest">Master Switches for AstroRestro Modules</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
        @foreach($features as $feature)
            <div class="card bg-base-100 shadow-xl border border-base-300 hover:border-primary transition-all">
                <div class="card-body">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="font-black text-xl">{{ $feature->label }}</h3>
                            <div class="badge badge-xs badge-ghost font-mono opacity-50 uppercase tracking-tighter">{{ $feature->key }}</div>
                        </div>
                        <input 
                            type="checkbox" 
                            class="toggle toggle-primary toggle-lg" 
                            {{ $feature->is_enabled ? 'checked' : '' }}
                            wire:click="toggleFeature({{ $feature->id }})" />
                    </div>
                    
                    <p class="text-sm opacity-70 mt-4 leading-relaxed italic">
                        {{ $feature->description ?? 'Enable or disable this module across all branches. Changes take effect immediately.' }}
                    </p>

                    <div class="card-actions justify-end mt-4">
                        @if($feature->is_enabled)
                            <div class="badge badge-success badge-sm font-black gap-2 px-3 py-3">
                                <div class="w-2 h-2 rounded-full bg-white animate-pulse"></div>
                                ACTIVE
                            </div>
                        @else
                            <div class="badge badge-ghost badge-sm font-black px-3 py-3">INACTIVE</div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="alert alert-info shadow-sm max-w-4xl mx-auto border border-info/30 mt-12">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="stroke-current shrink-0 w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <div>
            <h3 class="font-bold text-sm uppercase">Senior Partner Note:</h3>
            <div class="text-xs opacity-80">Enabling/Disabling features here uses high-performance Caching. If changes don't reflect, clear the app cache.</div>
        </div>
    </div>
</div>
