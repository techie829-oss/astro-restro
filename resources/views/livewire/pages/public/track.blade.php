<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;

new #[Layout('layouts.public')] class extends Component {
    public $orderNumber;
    public $order;

    public function mount($order_number) {
        $this->orderNumber = $order_number;
        $this->fetchOrder();
    }

    public function fetchOrder() {
        $this->order = Order::with(['items', 'branch'])
            ->where('order_number', $this->orderNumber)
            ->firstOrFail();
    }

    public function getStatusProgress() {
        $statuses = ['pending', 'confirmed', 'preparing', 'ready', 'served'];
        $current = array_search($this->order->status, $statuses);
        return $current !== false ? $current : 0;
    }
}; ?>

<div class="min-h-screen bg-base-200 py-12 px-4" wire:poll.5s="fetchOrder">
    <div class="max-w-3xl mx-auto">
        <!-- Order Header -->
        <div class="text-center mb-12">
            <div class="badge badge-primary font-black px-4 py-3 mb-4 italic uppercase">Live Tracking</div>
            <h1 class="text-4xl font-black italic tracking-tighter uppercase">Order <span class="text-primary">#{{ $order->order_number }}</span></h1>
            <p class="opacity-50 font-bold uppercase text-xs tracking-widest mt-2">{{ $order->branch->name }} Hub</p>
        </div>

        <!-- Progress Steps -->
        <div class="card bg-base-100 shadow-2xl border border-base-300 overflow-hidden mb-8">
            <div class="card-body py-12">
                @if($order->status === 'cancelled')
                    <div class="alert alert-error shadow-lg rounded-2xl">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="font-black italic uppercase">This order has been cancelled.</span>
                    </div>
                @else
                    <ul class="steps steps-vertical lg:steps-horizontal w-full">
                        <li class="step step-primary font-bold italic text-xs uppercase">Received</li>
                        <li class="step {{ $getStatusProgress() >= 1 ? 'step-primary' : '' }} font-bold italic text-xs uppercase">Confirmed</li>
                        <li class="step {{ $getStatusProgress() >= 2 ? 'step-primary' : '' }} font-bold italic text-xs uppercase">Preparing</li>
                        <li class="step {{ $getStatusProgress() >= 3 ? 'step-primary' : '' }} font-bold italic text-xs uppercase">Ready</li>
                        <li class="step {{ $getStatusProgress() >= 4 ? 'step-primary' : '' }} font-bold italic text-xs uppercase">Served</li>
                    </ul>
                @endif
            </div>
            
            <div class="bg-base-200/50 p-6 border-t border-base-300 text-center">
                <div class="text-lg font-black italic uppercase animate-pulse text-primary">
                    @if($order->status == 'pending') Waiting for Confirmation...
                    @elseif($order->status == 'confirmed') Order Accepted!
                    @elseif($order->status == 'preparing') Chef is working their magic...
                    @elseif($order->status == 'ready') Packaged & Ready!
                    @elseif($order->status == 'served') Hope you enjoyed your meal!
                    @endif
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="card bg-base-100 shadow-xl border border-base-300 overflow-hidden">
            <div class="card-body p-0">
                <div class="p-6 bg-base-200/30 border-b border-base-300">
                    <h3 class="font-black italic uppercase text-sm opacity-50 tracking-widest">Items in this order</h3>
                </div>
                <div class="p-6 space-y-4">
                    @foreach($order->items as $item)
                        <div class="flex justify-between items-center bg-base-200/20 p-4 rounded-2xl border border-base-300/50">
                            <div class="flex items-center gap-4">
                                <div class="badge badge-primary font-black italic">x{{ $item->quantity }}</div>
                                <span class="font-black italic text-sm">{{ $item->product_name }}</span>
                            </div>
                            <span class="font-black text-xs opacity-40 italic">In Prep</span>
                        </div>
                    @endforeach
                </div>
                <div class="p-8 border-t border-base-300 bg-base-200/50">
                    <div class="flex justify-between items-center">
                        <span class="font-black uppercase text-xs opacity-40 tracking-widest">Total Amount</span>
                        <span class="text-2xl font-black italic text-primary">₹{{ number_format($order->payable_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 text-center">
            <a href="/" wire:navigate class="btn btn-ghost btn-sm font-black italic opacity-50 hover:opacity-100">← Back to Outlet Selection</a>
        </div>
    </div>
</div>
