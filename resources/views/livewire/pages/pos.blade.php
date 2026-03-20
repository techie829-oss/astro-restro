<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Category;
use App\Models\Product;
use App\Models\Table;
use App\Models\Floor;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Recipe;
use App\Models\InventoryTransaction;
use App\Services\FeatureManager;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component {
    public $activeFloor = null;
    public $activeCategory = null;
    public $selectedTable = null;
    public $activeOrder = null;
    public $splitItems = []; 
    public $search = '';
    
    public $cart = [];
    public $subtotal = 0;
    public $taxAmount = 0;
    public $total = 0;

    public function selectCategory($id) { $this->activeCategory = $id; }

    public function selectTable($id) {
        $this->selectedTable = Table::find($id);
        if ($this->selectedTable && $this->selectedTable->status === 'occupied') {
            $this->activeOrder = Order::with('items')
                ->where('table_id', $id)
                ->where('status', '!=', 'paid')
                ->latest()
                ->first();
        } else {
            $this->activeOrder = null;
        }
        $this->splitItems = [];
    }

    public function toggleSplitItem($itemId) {
        if (in_array($itemId, $this->splitItems)) {
            $this->splitItems = array_diff($this->splitItems, [$itemId]);
        } else {
            $this->splitItems[] = $itemId;
        }
    }

    public function updateOrderStatus($id, $status) {
        $order = Order::find($id);
        if (!$order) return;
        
        $order->update(['status' => $status]);
        
        if ($status === 'paid' && $order->table_id) {
            $order->table->update(['status' => 'available', 'last_occupied_at' => null]);
        }

        \App\Services\AuditService::log('order_status_updated_pos', $order, ['status' => 'active'], ['status' => $status]);
        
        if ($this->selectedTable) {
            $this->selectTable($this->selectedTable->id);
        }
        
        $this->dispatch('notify', ['message' => 'Bill Settled!', 'type' => 'success']);
    }

    public function processSplitPayment() {
        if (empty($this->splitItems)) return;

        DB::transaction(function () {
            // For now, we log the audit. In a full system, we'd move these items to a new 'Paid' bill.
            \App\Services\AuditService::log('split_payment_processed', $this->activeOrder, ['items' => $this->splitItems]);
        });

        $this->dispatch('notify', ['message' => 'Split bill logged!', 'type' => 'success']);
        $this->selectTable($this->selectedTable->id);
    }

    public function addToCart($productId) {
        $product = Product::with('taxRate')->find($productId);
        if (!$product) return;

        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['quantity']++;
        } else {
            $this->cart[$productId] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->getPriceForBranch(auth()->user()->branch_id),
                'quantity' => 1,
                'tax_percentage' => $product->taxRate?->percentage ?? 0,
            ];
        }
        $this->calculateTotals();
    }

    public function calculateTotals() {
        $this->subtotal = 0; $this->taxAmount = 0;
        foreach ($this->cart as $item) {
            $itemTotal = $item['price'] * $item['quantity'];
            $this->subtotal += $itemTotal;
            $this->taxAmount += ($itemTotal * ($item['tax_percentage'] / 100));
        }
        $this->total = $this->subtotal + $this->taxAmount;
    }

    public function placeOrder() {
        if (empty($this->cart)) return;

        $orderData = DB::transaction(function () {
            $featureManager = new FeatureManager();
            $isTokenSystem = $featureManager->isEnabled('token_system');
            
            $tokenNumber = null;
            if ($isTokenSystem) {
                $todayOrders = Order::whereDate('created_at', now()->today())->count();
                $tokenNumber = $todayOrders + 1;
            }

            $order = Order::create([
                'branch_id' => auth()->user()->branch_id,
                'user_id' => auth()->id(),
                'table_id' => $this->selectedTable?->id,
                'order_number' => Order::generateOrderNumber(),
                'order_type' => $this->selectedTable ? 'dine_in' : 'takeaway',
                'status' => 'pending',
                'total_amount' => $this->subtotal,
                'tax_amount' => $this->taxAmount,
                'payable_amount' => $this->total,
                'notes' => $tokenNumber ? "TOKEN: #{$tokenNumber}" : null,
            ]);

            $trackInventory = $featureManager->isEnabled('inventory_tracking');

            foreach ($this->cart as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'tax_percentage' => $item['tax_percentage'],
                    'tax_amount' => ($item['price'] * $item['quantity']) * ($item['tax_percentage'] / 100),
                    'total_amount' => ($item['price'] * $item['quantity']) * (1 + $item['tax_percentage'] / 100),
                ]);

                if ($trackInventory) {
                    $recipes = Recipe::where('product_id', $item['id'])->get();
                    foreach ($recipes as $recipe) {
                        $deductQty = $recipe->quantity_required * $item['quantity'];
                        $recipe->inventoryItem->decrement('current_stock', $deductQty);
                        InventoryTransaction::create([
                            'branch_id' => auth()->user()->branch_id,
                            'inventory_item_id' => $recipe->inventory_item_id,
                            'user_id' => auth()->id(),
                            'type' => 'sale',
                            'quantity' => $deductQty,
                            'reason' => "Order #{$order->order_number}",
                        ]);
                    }
                }
            }

            if ($this->selectedTable) {
                $this->selectedTable->update([
                    'status' => 'occupied',
                    'last_occupied_at' => now()
                ]);
            }

            return ['number' => $order->order_number, 'token' => $tokenNumber];
        });

        $this->cart = []; $this->selectedTable = null; $this->calculateTotals();
        
        $msg = "Order #{$orderData['number']} placed!";
        if ($orderData['token']) $msg .= " Token: #{$orderData['token']}";
        
        $this->dispatch('notify', ['message' => $msg, 'type' => 'success']);
    }

    public function with() {
        $featureManager = new FeatureManager();
        $query = Product::query();
        if ($this->activeCategory) $query->where('category_id', $this->activeCategory);
        if ($this->search) $query->where('name', 'like', '%' . $this->search . '%');

        return [
            'floors' => Floor::with('tables')->get(),
            'categories' => Category::where('is_active', true)->get(),
            'products' => $query->get(),
            'showTables' => $featureManager->isEnabled('dine_in_tables'),
            'isTokenMode' => $featureManager->isEnabled('token_system'),
        ];
    }
}; ?>

<div x-data="{ 
    showToast: false, 
    toastMessage: '',
    init() {
        $wire.on('notify', (data) => {
            this.toastMessage = data[0].message;
            this.showToast = true;
            setTimeout(() => { this.showToast = false; }, 4000);
        });
    }
}">
    <!-- Toast Notification -->
    <template x-if="showToast">
        <div class="toast toast-top toast-end z-[100]">
            <div class="alert alert-success shadow-2xl border-2 border-white/20">
                <div class="flex flex-col">
                    <span class="font-black italic text-lg" x-text="toastMessage"></span>
                </div>
            </div>
        </div>
    </template>

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-4">
                <h2 class="font-black text-2xl tracking-tighter italic text-primary uppercase">Terminal v2</h2>
                @if($isTokenMode) <div class="badge badge-warning font-black italic">TOKEN MODE</div> @endif
            </div>
            <div class="flex gap-4">
                @if($selectedTable)
                    <div class="badge badge-secondary font-black px-4 py-4 gap-2 shadow-lg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        TABLE: {{ $selectedTable->name }}
                    </div>
                @endif
                <div class="badge badge-primary font-black px-4 py-4 shadow-lg italic">{{ auth()->user()->branch?->name }}</div>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-12 gap-6 h-[calc(100vh-12rem)]">
        
        <!-- Left: Tables (Conditional) -->
        @if($showTables)
            <div class="col-span-3 bg-base-100 rounded-[2rem] shadow-2xl border border-base-300 overflow-hidden flex flex-col animate-in slide-in-from-left-4 duration-500">
                <div class="p-6 border-b border-base-300 bg-base-200/30 flex justify-between items-center">
                    <h3 class="font-black uppercase text-xs tracking-widest opacity-50">Floor Plan</h3>
                    <button class="btn btn-xs btn-ghost font-black italic" wire:click="$set('selectedTable', null)">Reset</button>
                </div>
                <div class="flex-grow overflow-y-auto p-6 space-y-6">
                    @foreach($floors as $floor)
                        <div class="space-y-3">
                            <span class="text-[10px] font-black uppercase opacity-40 tracking-[0.2em]">{{ $floor->name }}</span>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach($floor->tables as $table)
                                    <button 
                                        wire:click="selectTable({{ $table->id }})"
                                        class="btn h-20 flex flex-col items-center justify-center gap-1 rounded-2xl transition-all duration-300 relative {{ $selectedTable && $selectedTable->id == $table->id ? 'btn-primary shadow-2xl scale-105 ring-4 ring-primary/20' : 'btn-outline border-base-300' }} {{ $table->status == 'occupied' ? 'btn-error' : '' }}">
                                        
                                        @if($table->status == 'occupied' && $table->last_occupied_at)
                                            <div class="absolute -top-2 -right-2 badge badge-neutral badge-xs font-black py-2 shadow-lg animate-pulse">
                                                {{ $table->last_occupied_at->diffInMinutes(now()) }}m
                                            </div>
                                        @endif

                                        <span class="text-sm font-black italic">{{ $table->name }}</span>
                                        <span class="text-[10px] font-bold opacity-50">{{ $table->capacity }} SEATS</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Middle: Menu -->
        <div class="{{ $showTables ? 'col-span-6' : 'col-span-9' }} bg-base-100 rounded-[2.5rem] shadow-2xl border border-base-300 overflow-hidden flex flex-col transition-all duration-500">
            <div class="p-6 border-b border-base-300 bg-base-200/30 flex gap-4">
                <div class="relative flex-grow">
                    <input type="text" placeholder="Search dish or scan barcode..." class="input input-bordered w-full rounded-2xl pl-12 font-bold italic" wire:model.live="search" />
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 absolute left-4 top-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
            </div>
            
            <div class="p-4 flex gap-3 overflow-x-auto no-scrollbar border-b border-base-300 bg-base-200/10">
                <button wire:click="selectCategory(null)" class="btn btn-sm rounded-xl px-6 {{ is_null($activeCategory) ? 'btn-primary shadow-lg' : 'btn-ghost border-base-300' }} font-black italic">ALL</button>
                @foreach($categories as $category)
                    <button wire:click="selectCategory({{ $category->id }})" class="btn btn-sm rounded-xl px-6 {{ $activeCategory == $category->id ? 'btn-primary shadow-lg' : 'btn-ghost border-base-300' }} font-black italic uppercase text-xs">{{ $category->name }}</button>
                @endforeach
            </div>

            <div class="flex-grow overflow-y-auto p-8">
                <div class="grid {{ $showTables ? 'grid-cols-3' : 'grid-cols-4' }} gap-6">
                    @foreach($products as $product)
                        <div 
                            wire:click="addToCart({{ $product->id }})"
                            class="card bg-base-100 border-2 border-base-200 hover:border-primary cursor-pointer active:scale-95 transition-all duration-300 group shadow-sm hover:shadow-2xl rounded-3xl overflow-hidden">
                            <div class="card-body p-5 gap-1">
                                <div class="flex justify-between items-start">
                                    <h4 class="font-black text-sm leading-tight h-10 line-clamp-2 group-hover:text-primary transition-colors italic">{{ $product->name }}</h4>
                                    <div class="w-3 h-3 rounded-full border-2 border-white shadow-sm {{ $product->is_veg ? 'bg-green-500' : 'bg-red-500' }}"></div>
                                </div>
                                <div class="mt-4 flex justify-between items-center">
                                    <span class="text-primary font-black text-xl tracking-tighter italic">₹{{ number_format($product->base_price, 0) }}</span>
                                    <div class="btn btn-circle btn-xs btn-primary shadow-lg">+</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Order Panel -->
        <div class="col-span-3 bg-base-100 rounded-[2rem] shadow-2xl border border-base-300 overflow-hidden flex flex-col animate-in slide-in-from-right-4 duration-500">
            <div class="p-6 border-b border-base-300 bg-base-200/30 flex justify-between items-center">
                <h3 class="font-black italic uppercase text-lg">{{ $activeOrder ? 'Active Bill' : 'Basket' }}</h3>
                <div class="badge badge-outline badge-sm font-black italic uppercase">{{ $selectedTable ? ($activeOrder ? 'Table ' . $selectedTable->name : 'Dine-in') : ($isTokenMode ? 'Token' : 'Pickup') }}</div>
            </div>
            
            <div class="flex-grow overflow-y-auto p-6 space-y-4">
                @if($activeOrder)
                    <!-- SPLIT BILLING VIEW -->
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-[10px] font-black opacity-40 uppercase tracking-widest italic">Select items to split</span>
                        <div class="badge badge-xs badge-secondary font-black">{{ count($splitItems) }} selected</div>
                    </div>
                    @foreach($activeOrder->items as $item)
                        <div 
                            wire:click="toggleSplitItem({{ $item->id }})"
                            class="flex items-center gap-4 p-3 rounded-2xl border-2 transition-all cursor-pointer {{ in_array($item->id, $this->splitItems) ? 'border-secondary bg-secondary/5 shadow-md' : 'border-base-200 hover:border-base-300' }}">
                            <div class="flex-grow">
                                <h5 class="text-sm font-black italic leading-tight">{{ $item->product_name }}</h5>
                                <span class="text-[10px] font-bold opacity-40 uppercase tracking-tighter">₹{{ number_format($item->price, 2) }}</span>
                            </div>
                            <span class="px-3 text-sm font-black italic text-secondary">×{{ $item->quantity }}</span>
                        </div>
                    @endforeach
                @else
                    <!-- STANDARD CART VIEW -->
                    @forelse($cart as $id => $item)
                        <div class="flex items-center gap-4 animate-in fade-in slide-in-from-right-2">
                            <div class="flex-grow">
                                <h5 class="text-sm font-black leading-tight italic">{{ $item['name'] }}</h5>
                                <span class="text-[10px] font-bold opacity-40 uppercase tracking-tighter">₹{{ number_format($item['price'], 2) }} unit</span>
                            </div>
                            <div class="flex items-center bg-base-200 rounded-xl p-1 gap-2 border border-base-300">
                                <span class="px-3 text-sm font-black italic">×{{ $item['quantity'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-20 opacity-20 italic flex flex-col items-center gap-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-20 w-20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                            <span class="font-black uppercase tracking-[0.2em] text-xs">Ready for Order</span>
                        </div>
                    @endforelse
                @endif
            </div>

            <div class="p-8 bg-base-200/50 border-t border-base-300 space-y-6">
                @if($activeOrder)
                    <div class="space-y-4">
                        <div class="flex justify-between text-2xl font-black text-secondary italic tracking-tighter">
                            <span>Selected</span>
                            <span>₹{{ number_format(collect($activeOrder->items)->whereIn('id', $splitItems)->sum('total_amount'), 2) }}</span>
                        </div>
                        <button 
                            wire:click="processSplitPayment"
                            class="btn btn-secondary btn-block btn-lg rounded-[1.5rem] font-black italic shadow-2xl shadow-secondary/30 {{ empty($splitItems) ? 'btn-disabled opacity-50' : '' }}"
                            @if(empty($splitItems)) disabled @endif>
                            PAY SELECTED →
                        </button>
                        <button wire:click="updateOrderStatus({{ $activeOrder->id }}, 'paid')" class="btn btn-ghost btn-block btn-xs opacity-50 font-black italic hover:opacity-100">SETTLE FULL BILL</button>
                    </div>
                @else
                    <div class="space-y-2">
                        <div class="flex justify-between text-xs font-black opacity-40 uppercase tracking-widest">
                            <span>Subtotal</span>
                            <span>₹{{ number_format($subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-2xl font-black text-primary italic tracking-tighter">
                            <span>Total Due</span>
                            <span>₹{{ number_format($total, 2) }}</span>
                        </div>
                    </div>
                    <button 
                        wire:click="placeOrder"
                        class="btn btn-primary btn-block btn-lg rounded-[1.5rem] font-black italic shadow-2xl shadow-primary/30 {{ empty($cart) ? 'btn-disabled opacity-50' : '' }}"
                        @if(empty($cart)) disabled @endif>
                        CONFIRM ORDER →
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
