<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component {
    public $date;

    public function mount() {
        $this->date = now()->format('Y-m-d');
    }

    public function with() {
        $start = now()->parse($this->date)->startOfDay();
        $end = now()->parse($this->date)->endOfDay();

        // 1. Financial Totals
        $stats = Order::whereBetween('created_at', [$start, $end])
            ->where('status', '!=', 'cancelled')
            ->selectRaw('
                COUNT(*) as total_orders,
                SUM(total_amount) as gross_sales,
                SUM(tax_amount) as total_tax,
                SUM(discount_amount) as total_discounts,
                SUM(payable_amount) as net_sales
            ')->first();

        // 2. Sales by Payment Method
        $paymentMethods = Order::whereBetween('created_at', [$start, $end])
            ->where('status', 'paid')
            ->groupBy('payment_method')
            ->selectRaw('payment_method, SUM(payable_amount) as total')
            ->get();

        // 3. Item-wise Summary
        $itemSummary = OrderItem::whereHas('order', function($q) use ($start, $end) {
                $q->whereBetween('created_at', [$start, $end])->where('status', '!=', 'cancelled');
            })
            ->select('product_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total_amount) as revenue'))
            ->groupBy('product_name')
            ->orderBy('qty', 'desc')
            ->get();

        return [
            'stats' => $stats,
            'paymentMethods' => $paymentMethods,
            'itemSummary' => $itemSummary,
        ];
    }
}; ?>

<div class="space-y-8 max-w-4xl mx-auto py-8">
    <!-- Header & Date Picker -->
    <div class="flex justify-between items-end bg-base-100 p-8 rounded-[2rem] shadow-xl border border-base-300">
        <div>
            <h2 class="text-4xl font-black text-primary italic uppercase tracking-tighter">Z-Report</h2>
            <p class="opacity-50 text-xs font-black uppercase tracking-widest mt-1">Daily Financial Reconciliation</p>
        </div>
        <div class="form-control">
            <x-input-label value="Select Report Date" />
            <input type="date" wire:model.live="date" class="input input-bordered rounded-xl font-bold italic" />
        </div>
    </div>

    <!-- Printable Report Area -->
    <div id="printable-report" class="card bg-base-100 shadow-2xl border border-base-300 overflow-hidden">
        <div class="card-body p-0">
            <!-- Report Header -->
            <div class="p-10 text-center border-b border-dashed border-base-300 bg-base-200/30">
                <h1 class="text-3xl font-black uppercase">{{ auth()->user()->branch->name }}</h1>
                <p class="text-sm opacity-60 font-bold mt-1">{{ auth()->user()->branch->address }}</p>
                <div class="divider w-24 mx-auto my-4 opacity-20"></div>
                <div class="badge badge-lg badge-primary font-black italic px-6 py-4">
                    BUSINESS DATE: {{ now()->parse($date)->format('d M, Y') }}
                </div>
            </div>

            <!-- Main Financials -->
            <div class="p-10 grid grid-cols-2 gap-12">
                <div class="space-y-4">
                    <h3 class="font-black text-xs uppercase tracking-[0.2em] opacity-40">Sales Summary</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between font-bold">
                            <span>Gross Sales</span>
                            <span>₹ {{ number_format($stats->gross_sales ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-error font-bold">
                            <span>Discounts</span>
                            <span>- ₹ {{ number_format($stats->total_discounts ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-info font-bold border-b border-base-300 pb-2">
                            <span>Tax Collected</span>
                            <span>+ ₹ {{ number_format($stats->total_tax ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-2xl font-black text-primary italic pt-2">
                            <span>Net Revenue</span>
                            <span>₹ {{ number_format($stats->net_sales ?? 0, 2) }}</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 border-l border-base-300 pl-12">
                    <h3 class="font-black text-xs uppercase tracking-[0.2em] opacity-40">Payment Breakdown</h3>
                    <div class="space-y-3">
                        @forelse($paymentMethods as $pm)
                            <div class="flex justify-between font-bold">
                                <span class="uppercase">{{ $pm->payment_method ?: 'Cash' }}</span>
                                <span>₹ {{ number_format($pm->total, 2) }}</span>
                            </div>
                        @empty
                            <p class="text-xs opacity-40 italic">No paid transactions recorded.</p>
                        @endforelse
                        <div class="divider opacity-10"></div>
                        <div class="flex justify-between text-sm font-black opacity-60">
                            <span>Total Transactions</span>
                            <span>{{ $stats->total_orders ?? 0 }} Orders</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Item-wise Consumption -->
            <div class="p-10 border-t border-base-300">
                <h3 class="font-black text-xs uppercase tracking-[0.2em] opacity-40 mb-6 text-center">Menu Item Performance</h3>
                <div class="overflow-x-auto">
                    <table class="table table-sm w-full">
                        <thead>
                            <tr class="opacity-50 uppercase text-[10px]">
                                <th>Dish Name</th>
                                <th class="text-center">Qty Sold</th>
                                <th class="text-right">Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itemSummary as $item)
                                <tr class="font-bold">
                                    <td class="italic">{{ $item->product_name }}</td>
                                    <td class="text-center font-black text-primary">{{ $item->qty }}</td>
                                    <td class="text-right">₹ {{ number_format($item->revenue, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Report Footer -->
            <div class="p-8 bg-base-200/50 text-center">
                <p class="text-[10px] font-black opacity-30 uppercase italic tracking-widest">
                    Report Generated At: {{ now()->format('d M Y, h:i A') }} • By: {{ auth()->user()->name }}
                </p>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="flex gap-4">
        <button onclick="window.print()" class="btn btn-primary flex-grow rounded-2xl font-black italic shadow-xl">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
            PRINT Z-REPORT
        </button>
        <button class="btn btn-outline flex-grow rounded-2xl font-black italic">EXPORT TO EXCEL</button>
    </div>
</div>
