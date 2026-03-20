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
            setTimeout(() => { this.showToast = false; }, 3000);
        });
    }
}" class="pb-10">
    <!-- Same UI code as before but logic is now stock-aware -->
    <template x-if="showToast">
        <div class="toast toast-top toast-center z-[100] mt-4">
            <div class="alert alert-success shadow-lg text-white font-bold rounded-2xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span x-text="toastMessage"></span>
            </div>
        </div>
    </template>

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-black text-2xl tracking-tight text-primary flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/></svg>
                POS Terminal
            </h2>
            <div class="flex gap-3 items-center">
                @if($selectedTable)
                    <div class="badge badge-secondary badge-lg font-black shadow-sm gap-2 uppercase tracking-wide">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20"/><path d="M2 12h20"/></svg>
                        {{ $selectedTable->name }}
                    </div>
                @else
                    <div class="badge badge-ghost badge-lg font-bold shadow-sm text-base-content/50 uppercase tracking-wide border-base-300">
                        Takeaway
                    </div>
                @endif
                <div class="badge badge-primary badge-lg font-black shadow-sm flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    {{ auth()->user()->branch?->name }}
                </div>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 h-[calc(100vh-10rem)] max-w-full">
        <!-- Main Content Area: Tables + Menu -->
        <div class="col-span-1 lg:col-span-8 flex flex-col gap-6 h-full">
            
            <!-- Quick Stats & Search Bar -->
            <div class="bg-base-100 rounded-3xl shadow-sm border border-base-200/60 p-4 flex gap-4 items-center flex-wrap md:flex-nowrap">
                <div class="relative flex-grow">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-base-content/40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input type="text" placeholder="Search for burgers, drinks, sides..." class="input input-lg input-bordered w-full pl-12 rounded-2xl bg-base-200/30 focus:bg-base-100 transition-colors border-base-200 focus:border-primary" wire:model.live="search" />
                </div>
                
                @if($showTables)
                <div class="dropdown dropdown-end">
                    <div tabindex="0" role="button" class="btn btn-lg btn-outline border-base-200 rounded-2xl gap-2 hover:border-primary hover:bg-primary/5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                        Select Table
                    </div>
                    <ul tabindex="0" class="dropdown-content z-[1] menu p-4 shadow-xl bg-base-100 rounded-box w-96 border border-base-200 mt-2 gap-4 max-h-96 overflow-y-auto">
                        <div class="flex justify-between items-center mb-2">
                            <span class="font-black text-lg">Floor Plan</span>
                            <button class="btn btn-xs btn-error btn-outline" wire:click="$set('selectedTable', null)">Clear Selection</button>
                        </div>
                        @foreach($floors as $floor)
                            <div>
                                <span class="text-xs font-black uppercase text-base-content/40 tracking-wider mb-2 block">{{ $floor->name }}</span>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach($floor->tables as $table)
                                        <button wire:click="selectTable({{ $table->id }})" class="btn flex flex-col items-center justify-center gap-1 border-base-200 hover:border-primary transition-all active:scale-95 h-auto py-3 
                                        {{ $selectedTable && $selectedTable->id == $table->id ? 'btn-primary shadow-md' : 'btn-ghost bg-base-200/50' }} 
                                        {{ $table->status == 'occupied' ? 'opacity-40 cursor-not-allowed' : '' }}">
                                            <span class="font-bold text-sm">{{ $table->name }}</span>
                                            <span class="badge badge-xs bg-base-100/50 border-none opacity-80">{{ $table->capacity }}p</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>

            <!-- Categories -->
            <div class="flex gap-3 overflow-x-auto pb-2 scrollbar-hide shrink-0">
                <button wire:click="selectCategory(null)" class="btn rounded-2xl px-6 font-bold shadow-sm transition-all {{ is_null($activeCategory) ? 'btn-primary shadow-primary/30' : 'bg-base-100 border-base-200 hover:border-primary text-base-content/70' }}">All Items</button>
                @foreach($categories as $category)
                    <button wire:click="selectCategory({{ $category->id }})" class="btn rounded-2xl px-6 font-bold shadow-sm transition-all whitespace-nowrap {{ $activeCategory == $category->id ? 'btn-primary shadow-primary/30' : 'bg-base-100 border-base-200 hover:border-primary text-base-content/70' }}">{{ $category->name }}</button>
                @endforeach
            </div>

            <!-- Products Grid -->
            <div class="flex-grow overflow-y-auto pr-2 custom-scrollbar">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach($products as $product)
                        <div wire:click="addToCart({{ $product->id }})" class="card bg-base-100 rounded-3xl border border-base-200 hover:border-primary/50 cursor-pointer active:scale-95 transition-all duration-200 shadow-sm hover:shadow-xl group overflow-hidden flex flex-col h-56">
                            <div class="h-28 bg-gradient-to-br from-base-200 to-base-300 w-full relative overflow-hidden">
                                <!-- Placeholder pattern -->
                                <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 2px 2px, currentColor 1px, transparent 0); background-size: 16px 16px;"></div>
                                <div class="absolute inset-0 flex items-center justify-center text-base-content/20 group-hover:text-primary/40 transition-colors group-hover:scale-110 duration-300">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" x2="6" y1="1" y2="4"/><line x1="10" x2="10" y1="1" y2="4"/><line x1="14" x2="14" y1="1" y2="4"/></svg>
                                </div>
                            </div>
                            <div class="card-body p-4 gap-1 flex flex-col justify-between items-center text-center flex-grow bg-base-100">
                                <h4 class="font-bold text-sm leading-tight line-clamp-2 text-base-content group-hover:text-primary transition-colors">{{ $product->name }}</h4>
                                <span class="text-primary font-black text-xl tracking-tight">₹{{ number_format($product->base_price, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                @if($products->isEmpty())
                <div class="flex flex-col items-center justify-center h-full text-base-content/40 py-12">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" class="mb-4"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <p class="font-bold text-lg">No items found</p>
                    <p class="text-sm">Try adjusting your search or category filter</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Right: Order Cart Sidebar -->
        <div class="col-span-1 lg:col-span-4 bg-base-100 rounded-[2rem] shadow-xl border border-base-200 overflow-hidden flex flex-col h-full relative">
            
            <div class="p-6 border-b border-base-200 bg-base-100 flex justify-between items-center z-10 relative">
                <div class="flex items-center gap-3">
                    <div class="bg-primary/10 text-primary p-3 rounded-2xl">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    </div>
                    <div>
                        <h3 class="font-black text-xl leading-none">Current Order</h3>
                        <span class="text-xs font-bold text-base-content/50 uppercase tracking-widest mt-1 block">{{ array_sum(array_column($cart, 'quantity')) }} Items</span>
                    </div>
                </div>
                
                <div class="badge badge-sm badge-outline font-bold {{ $selectedTable ? 'badge-secondary' : 'badge-ghost border-base-300' }}">{{ $selectedTable ? 'Dine-in' : 'Takeaway' }}</div>
            </div>

            <!-- Cart Items -->
            <div class="flex-grow overflow-y-auto p-4 space-y-3 bg-base-200/30 custom-scrollbar">
                @if($activeOrder)
                    <!-- SPLIT BILLING VIEW -->
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-[10px] font-black opacity-40 uppercase tracking-widest italic">Select items to split</span>
                        <div class="badge badge-xs badge-secondary font-black">{{ count($splitItems) }} selected</div>
                    </div>
                    @foreach($activeOrder->items as $item)
                        <div 
                            wire:click="toggleSplitItem({{ $item->id }})"
                            class="flex items-center gap-4 p-3 rounded-2xl bg-base-100 border-2 transition-all cursor-pointer {{ in_array($item->id, $this->splitItems) ? 'border-secondary bg-secondary/5 shadow-md' : 'border-base-200 hover:border-base-300' }}">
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
                        <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-sm flex items-center gap-4 group hover:border-primary/30 transition-colors">
                            <div class="bg-base-200 text-base-content font-black w-10 h-10 rounded-xl flex items-center justify-center text-lg shrink-0">
                                {{ $item['quantity'] }}
                            </div>
                            <div class="flex-grow">
                                <h5 class="text-sm font-bold text-base-content leading-tight">{{ $item['name'] }}</h5>
                                <span class="text-xs font-bold text-base-content/50">₹{{ number_format($item['price'], 2) }} / ea</span>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-black text-base-content">₹{{ number_format($item['price'] * $item['quantity'], 2) }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="flex flex-col items-center justify-center h-full text-base-content/30 space-y-4 py-12">
                            <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                            <span class="font-bold text-lg">Basket is empty</span>
                        </div>
                    @endforelse
                @endif
            </div>

            <!-- Totals & Checkout -->
            <div class="bg-base-100 p-6 border-t border-base-200 shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.1)] z-10 relative space-y-4">
                @if($activeOrder)
                    <div class="space-y-4">
                        <div class="flex justify-between text-2xl font-black text-secondary italic tracking-tighter">
                            <span>Selected</span>
                            <span>₹{{ number_format(collect($activeOrder->items)->whereIn('id', $splitItems)->sum('total_amount'), 2) }}</span>
                        </div>
                        <button 
                            wire:click="processSplitPayment"
                            class="btn btn-secondary btn-block btn-lg rounded-2xl font-black italic shadow-lg shadow-secondary/30 {{ empty($splitItems) ? 'btn-disabled opacity-50' : '' }}"
                            @if(empty($splitItems)) disabled @endif>
                            PAY SELECTED →
                        </button>
                        <button wire:click="updateOrderStatus({{ $activeOrder->id }}, 'paid')" class="btn btn-ghost btn-block btn-xs opacity-50 font-black italic hover:opacity-100">SETTLE FULL BILL</button>
                    </div>
                @else
                    <div class="space-y-2">
                        <div class="flex justify-between text-base-content/60 font-bold text-sm">
                            <span>Subtotal</span>
                            <span>₹{{ number_format($subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-base-content/60 font-bold text-sm">
                            <span>Tax</span>
                            <span>₹{{ number_format($taxAmount, 2) }}</span>
                        </div>
                        <div class="divider my-1 opacity-20"></div>
                        <div class="flex justify-between text-3xl font-black text-base-content tracking-tight">
                            <span>Total</span>
                            <span class="text-primary">₹{{ number_format($total, 2) }}</span>
                        </div>
                    </div>
                    
                    <button wire:click="placeOrder" class="btn btn-primary btn-block h-16 rounded-2xl text-lg font-black shadow-lg shadow-primary/30 transition-all active:scale-95 {{ empty($cart) ? 'btn-disabled opacity-50' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                        Confirm & Send
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
