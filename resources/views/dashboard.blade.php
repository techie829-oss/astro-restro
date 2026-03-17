<x-app-layout>
    <x-slot name="header">
        {{ __('Dashboard') }}
    </x-slot>

    <div class="space-y-6">
        <!-- Stats Section (DaisyUI) -->
        <div class="stats shadow bg-base-100 w-full border border-base-300">
            <div class="stat">
                <div class="stat-figure text-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="inline-block w-8 h-8 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="stat-title text-base-content/60">Total Orders (Today)</div>
                <div class="stat-value text-primary">0</div>
                <div class="stat-desc text-base-content/50">Across {{ auth()->user()->branch?->name ?? 'all branches' }}</div>
            </div>
            
            <div class="stat">
                <div class="stat-figure text-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="inline-block w-8 h-8 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m14 4a2 2 0 100-4m0 4a2 2 0 110-4M6 20h12M6 4h12"></path></svg>
                </div>
                <div class="stat-title text-base-content/60">Active Tables</div>
                <div class="stat-value text-secondary">0</div>
                <div class="stat-desc text-base-content/50">Currently occupied</div>
            </div>
            
            <div class="stat">
                <div class="stat-figure text-accent">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="inline-block w-8 h-8 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                </div>
                <div class="stat-title text-base-content/60">Revenue (Today)</div>
                <div class="stat-value text-accent">₹ 0.00</div>
                <div class="stat-desc text-base-content/50">Real-time update</div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Launch POS Card -->
            <div class="card bg-base-100 shadow-xl border border-base-300">
                <div class="card-body">
                    <h2 class="card-title text-2xl font-black">Quick Billing</h2>
                    <p class="opacity-70">Launch the Point of Sale interface to start taking orders from customers.</p>
                    <div class="card-actions justify-end">
                        <a href="{{ route('pos') }}" wire:navigate class="btn btn-primary btn-block">
                            Launch POS Terminal
                        </a>
                    </div>
                </div>
            </div>

            <!-- Launch KDS Card -->
            <div class="card bg-base-100 shadow-xl border border-base-300">
                <div class="card-body">
                    <h2 class="card-title text-2xl font-black">Kitchen Display</h2>
                    <p class="opacity-70">Manage incoming orders in real-time. Update cooking status and notify waiters.</p>
                    <div class="card-actions justify-end">
                        <a href="{{ route('kds') }}" wire:navigate class="btn btn-secondary btn-block">
                            Launch KDS Screen
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
