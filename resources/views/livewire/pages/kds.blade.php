<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;
use App\Models\OrderItem;

new #[Layout('layouts.app')] class extends Component {
    
    public function printKOT($orderId) {
        $order = Order::with(['items', 'table'])->find($orderId);
        $rawData = \App\Services\PrinterService::generateKOT($order);
        $this->dispatch('notify', ['message' => 'KOT generated for ' . $order->order_number, 'type' => 'info']);
    }

    public function updateStatus($orderId, $status) {
        $order = Order::find($orderId);
        if ($order) {
            $order->update(['status' => $status]);
            
            // If served, update table status back to available (for now)
            if ($status === 'served' && $order->table_id) {
                $order->table->update(['status' => 'available']);
            }
        }
        
        $this->dispatch('notify', ['message' => 'Order status updated to ' . $status, 'type' => 'info']);
    }

    public function with() {
        return [
            // Only show active orders for the kitchen
            'orders' => Order::with(['items', 'table', 'user'])
                ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
                ->orderBy('created_at', 'asc')
                ->get(),
        ];
    }
}; ?>

<div wire:poll.10s>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl leading-tight text-primary flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                Kitchen Display System (KDS)
            </h2>
            <div class="badge badge-accent font-bold px-4 py-3">{{ auth()->user()->branch?->name }}</div>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @forelse($orders as $order)
            <div class="card bg-base-100 shadow-xl border-t-4 {{ $order->status == 'ready' ? 'border-success' : ($order->status == 'preparing' ? 'border-warning' : 'border-primary') }}">
                <div class="card-body p-5">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="font-black text-lg">{{ $order->order_number }}</h3>
                            <span class="badge badge-sm badge-ghost opacity-50">{{ $order->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            @if($order->table_id)
                                <span class="badge badge-secondary font-bold">{{ $order->table->name }}</span>
                            @else
                                <span class="badge badge-outline badge-sm uppercase">Takeaway</span>
                            @endif
                            <span class="text-[10px] opacity-50 uppercase font-bold italic">By: {{ $order->user->name }}</span>
                        </div>
                    </div>

                    <div class="divider my-0 opacity-20"></div>

                    <div class="py-4 space-y-2">
                        @foreach($order->items as $item)
                            <div class="flex justify-between items-center bg-base-200/50 p-2 rounded-lg">
                                <span class="font-bold text-sm flex-grow">
                                    <span class="text-primary mr-1">{{ $item->quantity }}x</span>
                                    {{ $item->product_name }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="card-actions flex flex-col gap-2 mt-4">
                        <button wire:click="printKOT({{ $order->id }})" class="btn btn-ghost btn-outline btn-block btn-xs uppercase font-black italic">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                            Print KOT
                        </button>
                        
                        @if($order->status == 'pending')
                            <button wire:click="updateStatus({{ $order->id }}, 'preparing')" class="btn btn-warning btn-block btn-sm shadow-md">Start Cooking</button>
                        @elseif($order->status == 'preparing')
                            <button wire:click="updateStatus({{ $order->id }}, 'ready')" class="btn btn-success btn-block btn-sm shadow-md">Mark as Ready</button>
                        @elseif($order->status == 'ready')
                            <button wire:click="updateStatus({{ $order->id }}, 'served')" class="btn btn-primary btn-block btn-sm shadow-md italic">Serve Order</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full flex flex-col items-center justify-center py-24 opacity-30 italic gap-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                <h3 class="text-2xl font-bold">No Pending Orders</h3>
                <p>Enjoy the break!</p>
            </div>
        @endforelse
    </div>
</div>
