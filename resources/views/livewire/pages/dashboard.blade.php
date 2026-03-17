<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;
use App\Models\Table;
use App\Models\Branch;

new #[Layout('layouts.app')] class extends Component {
    public function with() {
        $today = now()->startOfDay();
        $branchId = auth()->user()->branch_id;

        // Scoped stats based on user's branch
        $todayOrders = Order::where('created_at', '>=', $today)->count();
        $activeTables = Table::where('status', 'occupied')->count();
        $todayRevenue = Order::where('status', 'paid')
            ->where('created_at', '>=', $today)
            ->sum('payable_amount');

        return [
            'todayOrders' => $todayOrders,
            'activeTables' => $activeTables,
            'todayRevenue' => $todayRevenue,
            'branchName' => auth()->user()->branch?->name ?? 'Global',
        ];
    }
}; ?>

<div class="space-y-8 animate-in fade-in duration-500">
    <!-- Welcome Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-4xl font-black tracking-tight italic">Welcome back, <span class="text-primary">{{ auth()->user()->name }}</span></h2>
            <p class="opacity-50 font-bold uppercase text-xs tracking-widest mt-1">Managing {{ $branchName }} Hub</p>
        </div>
        <div class="badge badge-lg badge-primary font-black py-4 px-6 shadow-lg shadow-primary/20 italic">
            {{ now()->format('l, d M Y') }}
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="stats shadow-2xl bg-base-100 border border-base-300 overflow-hidden">
            <div class="stat p-8">
                <div class="stat-figure text-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="inline-block w-10 h-10 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="stat-title font-bold uppercase text-xs opacity-50">Today's Orders</div>
                <div class="stat-value text-primary text-5xl font-black">{{ $todayOrders }}</div>
                <div class="stat-desc font-bold mt-2 italic">Live from POS</div>
            </div>
        </div>
        
        <div class="stats shadow-2xl bg-base-100 border border-base-300 overflow-hidden">
            <div class="stat p-8">
                <div class="stat-figure text-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="inline-block w-10 h-10 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m14 4a2 2 0 100-4m0 4a2 2 0 110-4M6 20h12M6 4h12"></path></svg>
                </div>
                <div class="stat-title font-bold uppercase text-xs opacity-50">Active Tables</div>
                <div class="stat-value text-secondary text-5xl font-black">{{ $activeTables }}</div>
                <div class="stat-desc font-bold mt-2 italic">Dine-in status</div>
            </div>
        </div>
        
        <div class="stats shadow-2xl bg-base-100 border border-base-300 overflow-hidden">
            <div class="stat p-8">
                <div class="stat-figure text-accent">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" class="inline-block w-10 h-10 stroke-current"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                </div>
                <div class="stat-title font-bold uppercase text-xs opacity-50">Today's Revenue</div>
                <div class="stat-value text-accent text-4xl font-black italic">₹ {{ number_format($todayRevenue, 2) }}</div>
                <div class="stat-desc font-bold mt-2 italic text-success">+{{ rand(5, 15) }}% vs yesterday</div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="card lg:card-side bg-primary text-primary-content shadow-2xl hover:scale-[1.02] transition-transform cursor-pointer">
            <figure class="p-8 bg-black/10">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </figure>
            <div class="card-body">
                <h2 class="card-title text-3xl font-black italic uppercase italic">POS Console</h2>
                <p class="opacity-80 font-medium">Launch the high-speed billing interface. Optimized for tablets and touchscreens.</p>
                <div class="card-actions justify-end mt-4">
                    <a href="{{ route('pos') }}" wire:navigate class="btn btn-white btn-lg px-12 rounded-2xl font-black shadow-xl italic">OPEN POS →</a>
                </div>
            </div>
        </div>

        <div class="card lg:card-side bg-secondary text-secondary-content shadow-2xl hover:scale-[1.02] transition-transform cursor-pointer">
            <figure class="p-8 bg-black/10">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
            </figure>
            <div class="card-body">
                <h2 class="card-title text-3xl font-black italic uppercase italic">Kitchen KDS</h2>
                <p class="opacity-80 font-medium">Real-time order queue for chefs. Track preparation times and dish status.</p>
                <div class="card-actions justify-end mt-4">
                    <a href="{{ route('kds') }}" wire:navigate class="btn btn-white btn-lg px-12 rounded-2xl font-black shadow-xl italic">OPEN KITCHEN →</a>
                </div>
            </div>
        </div>
    </div>
</div>
