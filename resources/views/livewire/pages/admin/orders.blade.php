<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    public $status = '';
    public $search = '';
    public $selectedOrder = null;

    public function viewOrder($id) {
        $this->selectedOrder = Order::with(['items', 'table', 'user', 'branch'])->find($id);
    }

    public function printBill($id) {
        $order = Order::with(['items', 'branch', 'user'])->find($id);
        if ($order) {
            $rawData = \App\Services\PrinterService::generateReceipt($order);
            $this->dispatch('notify', ['message' => 'Receipt generated for ' . $order->order_number, 'type' => 'success']);
        }
    }

    public function updateOrderStatus($id, $status) {
        $order = Order::find($id);
        if (!$order) return;
        
        $oldStatus = $order->status;
        $order->update(['status' => $status]);
        
        // LOG AUDIT
        \App\Services\AuditService::log('order_status_updated', $order, ['status' => $oldStatus], ['status' => $status]);

        if ($this->selectedOrder && $this->selectedOrder->id == $id) {
            $this->viewOrder($id);
        }
        $this->dispatch('notify', ['message' => 'Order status updated', 'type' => 'success']);
    }

    public function with() {
        $query = Order::with(['table', 'user', 'branch'])->latest();

        if ($this->status) {
            $query->where('status', $this->status);
        }

        if ($this->search) {
            $query->where('order_number', 'like', '%' . $this->search . '%');
        }

        return [
            'orders' => $query->paginate(10),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-black text-primary">Order History</h2>
        <div class="flex gap-2">
            <input type="text" placeholder="Search Order #" class="input input-bordered input-sm rounded-lg" wire:model.live="search" />
            <select wire:model.live="status" class="select select-bordered select-sm rounded-lg">
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="preparing">Preparing</option>
                <option value="ready">Ready</option>
                <option value="served">Served</option>
                <option value="paid">Paid</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card bg-base-100 shadow-xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200 uppercase text-xs">
                        <th>Order Info</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <div class="font-black">{{ $order->order_number }}</div>
                                <div class="text-[10px] opacity-50 font-bold uppercase">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td>
                                <div class="badge badge-outline badge-xs uppercase font-bold">{{ str_replace('_', ' ', $order->order_type) }}</div>
                                @if($order->table) <div class="text-xs font-bold text-secondary">{{ $order->table->name }}</div> @endif
                            </td>
                            <td class="font-black text-primary">₹ {{ number_format($order->payable_amount, 2) }}</td>
                            <td>
                                <div class="badge badge-sm font-bold uppercase 
                                    {{ $order->status == 'paid' ? 'badge-success' : '' }}
                                    {{ $order->status == 'pending' ? 'badge-primary' : '' }}
                                    {{ $order->status == 'cancelled' ? 'badge-error' : '' }}
                                    {{ in_array($order->status, ['preparing', 'ready']) ? 'badge-warning' : '' }}
                                ">{{ $order->status }}</div>
                            </td>
                            <td>
                                <div class="badge badge-ghost badge-xs uppercase font-black opacity-50">{{ $order->payment_status }}</div>
                            </td>
                            <td class="text-right">
                                <button wire:click="viewOrder({{ $order->id }})" onclick="order_details_modal.showModal()" class="btn btn-ghost btn-xs text-info font-bold underline">Details</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 opacity-50 italic font-bold">No orders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-base-300">
            {{ $orders->links() }}
        </div>
    </div>

    <!-- Order Details Modal -->
    <dialog id="order_details_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl max-w-3xl">
            @if($selectedOrder)
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h3 class="font-black text-2xl text-primary">{{ $selectedOrder->order_number }}</h3>
                        <p class="text-xs opacity-50 font-bold uppercase">{{ $selectedOrder->branch->name }} • {{ $selectedOrder->created_at->format('F d, Y h:i A') }}</p>
                    </div>
                    <div class="badge badge-lg badge-primary font-black uppercase">{{ $selectedOrder->status }}</div>
                </div>

                <div class="grid grid-cols-2 gap-8">
                    <div>
                        <h4 class="font-bold text-sm uppercase opacity-50 mb-4 tracking-widest">Items Ordered</h4>
                        <div class="space-y-3">
                            @foreach($selectedOrder->items as $item)
                                <div class="flex justify-between items-center bg-base-200/50 p-3 rounded-xl border border-base-300/50">
                                    <div>
                                        <div class="font-bold text-sm">{{ $item->product_name }}</div>
                                        <div class="text-[10px] opacity-50 font-black">₹ {{ number_format($item->price, 2) }} × {{ $item->quantity }}</div>
                                    </div>
                                    <div class="font-black text-sm text-primary">₹ {{ number_format($item->total_amount, 2) }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="bg-base-200/30 p-6 rounded-2xl border border-base-300">
                            <h4 class="font-bold text-sm uppercase opacity-50 mb-4 tracking-widest text-center">Payment Summary</h4>
                            <div class="space-y-2">
                                <div class="flex justify-between text-sm">
                                    <span>Subtotal</span>
                                    <span class="font-bold">₹ {{ number_format($selectedOrder->total_amount, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span>Total Tax</span>
                                    <span class="font-bold">₹ {{ number_format($selectedOrder->tax_amount, 2) }}</span>
                                </div>
                                <div class="divider my-1 opacity-20"></div>
                                <div class="flex justify-between text-xl font-black text-primary">
                                    <span>Total</span>
                                    <span>₹ {{ number_format($selectedOrder->payable_amount, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <h4 class="font-bold text-xs uppercase opacity-50 mb-1">Actions</h4>
                            <div class="flex flex-wrap gap-2">
                                <button wire:click="printBill({{ $selectedOrder->id }})" class="btn btn-primary btn-sm flex-grow font-black italic">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                    Print Receipt
                                </button>
                                @if($selectedOrder->status != 'paid')
                                    <button wire:click="updateOrderStatus({{ $selectedOrder->id }}, 'paid')" class="btn btn-success btn-sm flex-grow font-black italic">Mark as PAID</button>
                                @endif
                                @if($selectedOrder->status != 'cancelled')
                                    <button wire:click="updateOrderStatus({{ $selectedOrder->id }}, 'cancelled')" class="btn btn-ghost btn-sm text-error border-error/20 flex-grow font-bold">Cancel Order</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            <div class="modal-action">
                <button type="button" onclick="order_details_modal.close()" class="btn btn-ghost">Close</button>
            </div>
        </div>
    </dialog>
</div>
