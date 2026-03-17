<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component {
    
    public function with() {
        // Real analytics logic
        $today = now()->startOfDay();
        
        $totalRevenue = Order::where('status', 'paid')->where('created_at', '>=', $today)->sum('payable_amount');
        $totalOrders = Order::where('created_at', '>=', $today)->count();
        $pendingOrders = Order::whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])->count();
        
        // Top selling products (SQL aggregation for performance)
        $topProducts = OrderItem::select('product_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(total_amount) as total_revenue'))
            ->groupBy('product_name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get();

        return [
            'revenue' => $totalRevenue,
            'orders_count' => $totalOrders,
            'pending_count' => $pendingOrders,
            'topProducts' => $topProducts,
            'recentOrders' => Order::with('branch')->latest()->limit(5)->get(),
        ];
    }
}; ?>

<div class="space-y-8">
    <div class="flex justify-between items-center">
        <h2 class="text-3xl font-black text-primary">Enterprise Insights</h2>
        <div class="badge badge-lg badge-outline font-bold">{{ now()->format('d M, Y') }}</div>
    </div>

    <!-- Analytics Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="card bg-primary text-primary-content shadow-2xl">
            <div class="card-body">
                <div class="flex justify-between items-center opacity-80">
                    <span class="font-bold uppercase text-xs tracking-widest">Daily Revenue</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
                <div class="text-4xl font-black mt-2">₹ {{ number_format($revenue, 2) }}</div>
                <p class="text-xs mt-2 font-bold opacity-70 italic">Paid orders only (Today)</p>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300 shadow-xl">
            <div class="card-body">
                <div class="flex justify-between items-center opacity-50">
                    <span class="font-bold uppercase text-xs tracking-widest">Total Orders</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                </div>
                <div class="text-4xl font-black mt-2">{{ $orders_count }}</div>
                <p class="text-xs mt-2 font-bold text-success italic">{{ $pending_count }} active in kitchen</p>
            </div>
        </div>

        <div class="card bg-base-100 border border-base-300 shadow-xl">
            <div class="card-body">
                <div class="flex justify-between items-center opacity-50">
                    <span class="font-bold uppercase text-xs tracking-widest">Top Performance</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                </div>
                <div class="text-xl font-black mt-2 truncate">{{ $topProducts->first()->product_name ?? 'No Sales' }}</div>
                <p class="text-xs mt-2 font-bold text-primary italic">Highest selling item</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Top Products List -->
        <div class="card bg-base-100 border border-base-300 shadow-xl overflow-hidden">
            <div class="p-6 bg-base-200/50 border-b border-base-300">
                <h3 class="font-black text-lg">Top Selling Items</h3>
            </div>
            <div class="p-0">
                <table class="table table-zebra w-full">
                    <thead>
                        <tr class="text-[10px] opacity-50 uppercase">
                            <th>Item Name</th>
                            <th>Qty</th>
                            <th class="text-right">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topProducts as $product)
                            <tr>
                                <td class="font-bold text-sm">{{ $product->product_name }}</td>
                                <td class="font-black text-primary">{{ $product->total_qty }}</td>
                                <td class="text-right font-bold italic">₹ {{ number_format($product->total_revenue, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Order Pulse -->
        <div class="card bg-base-100 border border-base-300 shadow-xl overflow-hidden">
            <div class="p-6 bg-base-200/50 border-b border-base-300">
                <h3 class="font-black text-lg">Recent Order Pulse</h3>
            </div>
            <div class="card-body p-4 space-y-4">
                @foreach($recentOrders as $order)
                    <div class="flex items-center gap-4 bg-base-200/30 p-3 rounded-2xl border border-base-300/50 hover:border-primary transition-colors cursor-default">
                        <div class="badge badge-primary badge-sm font-black">{{ $order->status }}</div>
                        <div class="flex-grow">
                            <div class="font-black text-sm">{{ $order->order_number }}</div>
                            <div class="text-[10px] opacity-50 font-bold uppercase">{{ $order->branch->name }}</div>
                        </div>
                        <div class="text-right font-black text-primary">₹ {{ number_format($order->payable_amount, 2) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
