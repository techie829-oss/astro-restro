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
    public $search = '';
    
    public $cart = [];
    public $subtotal = 0;
    public $taxAmount = 0;
    public $total = 0;

    public function selectCategory($id) { $this->activeCategory = $id; }
    public function selectTable($id) { $this->selectedTable = Table::find($id); }

    public function addToCart($productId) {
        $product = Product::with('taxRate')->find($productId);
        if (!$product) return;

        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['quantity']++;
        } else {
            $this->cart[$productId] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->base_price,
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

        DB::transaction(function () {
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
            ]);

            $featureManager = new FeatureManager();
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

                // Inventory Deduction Logic (Recipe Based)
                if ($trackInventory) {
                    $recipes = Recipe::where('product_id', $item['id'])->get();
                    foreach ($recipes as $recipe) {
                        $deductQty = $recipe->quantity_required * $item['quantity'];
                        
                        // Deduct from Stock
                        $recipe->inventoryItem->decrement('current_stock', $deductQty);

                        // Record Transaction
                        InventoryTransaction::create([
                            'branch_id' => auth()->user()->branch_id,
                            'inventory_item_id' => $recipe->inventory_item_id,
                            'user_id' => auth()->id(),
                            'type' => 'sale',
                            'quantity' => $deductQty,
                            'reason' => "Sale of {$item['name']} (Order #{$order->order_number})",
                        ]);
                    }
                }
            }

            if ($this->selectedTable) {
                $this->selectedTable->update(['status' => 'occupied']);
            }
        });

        $this->cart = []; $this->selectedTable = null; $this->calculateTotals();
        $this->dispatch('notify', ['message' => 'Order placed & Stock adjusted!', 'type' => 'success']);
    }

    public function with() {
        $query = Product::query();
        if ($this->activeCategory) $query->where('category_id', $this->activeCategory);
        if ($this->search) $query->where('name', 'like', '%' . $this->search . '%');

        return [
            'floors' => Floor::with('tables')->get(),
            'categories' => Category::where('is_active', true)->get(),
            'products' => $query->get(),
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
}">
    <!-- Same UI code as before but logic is now stock-aware -->
    <template x-if="showToast">
        <div class="toast toast-top toast-end z-[100]">
            <div class="alert alert-success shadow-lg">
                <span x-text="toastMessage"></span>
            </div>
        </div>
    </template>

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl leading-tight text-primary">POS Terminal</h2>
            <div class="flex gap-4">
                @if($selectedTable)
                    <div class="badge badge-secondary font-bold px-4 py-3 gap-2">SELECTED: {{ $selectedTable->name }}</div>
                @endif
                <div class="badge badge-primary font-bold px-4 py-3">{{ auth()->user()->branch?->name }}</div>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-12 gap-6 h-[calc(100vh-12rem)]">
        <!-- Left: Tables -->
        <div class="col-span-3 bg-base-100 rounded-2xl shadow-sm border border-base-300 overflow-hidden flex flex-col">
            <div class="p-4 border-b border-base-300 flex justify-between items-center">
                <h3 class="font-bold text-lg">Floor Plan</h3>
                <button class="btn btn-xs btn-ghost" wire:click="$set('selectedTable', null)">Clear</button>
            </div>
            <div class="flex-grow overflow-y-auto p-4 space-y-4">
                @foreach($floors as $floor)
                    <div class="space-y-2">
                        <span class="text-xs font-black uppercase opacity-50">{{ $floor->name }}</span>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($floor->tables as $table)
                                <button wire:click="selectTable({{ $table->id }})" class="btn h-16 flex flex-col items-center justify-center gap-1 border-base-300 transition-all active:scale-95 {{ $selectedTable && $selectedTable->id == $table->id ? 'btn-primary shadow-lg ring-4 ring-primary/20' : 'btn-outline' }} {{ $table->status == 'occupied' ? 'btn-error opacity-50' : '' }}">
                                    <span class="text-xs font-bold">{{ $table->name }}</span>
                                    <span class="badge badge-xs badge-ghost opacity-50">{{ $table->capacity }}p</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Middle: Menu -->
        <div class="col-span-6 bg-base-100 rounded-2xl shadow-sm border border-base-300 overflow-hidden flex flex-col">
            <div class="p-4 border-b border-base-300 bg-base-200/50">
                <input type="text" placeholder="Search menu items..." class="input input-bordered w-full rounded-xl" wire:model.live="search" />
            </div>
            <div class="p-4 flex gap-2 overflow-x-auto border-b border-base-300 bg-base-200/20">
                <button wire:click="selectCategory(null)" class="btn btn-sm rounded-lg {{ is_null($activeCategory) ? 'btn-primary' : 'btn-ghost' }}">All</button>
                @foreach($categories as $category)
                    <button wire:click="selectCategory({{ $category->id }})" class="btn btn-sm rounded-lg {{ $activeCategory == $category->id ? 'btn-primary' : 'btn-ghost border-base-300' }}">{{ $category->name }}</button>
                @endforeach
            </div>
            <div class="flex-grow overflow-y-auto p-4">
                <div class="grid grid-cols-3 gap-4">
                    @foreach($products as $product)
                        <div wire:click="addToCart({{ $product->id }})" class="card bg-base-100 border border-base-300 hover:border-primary cursor-pointer active:scale-95 transition-all shadow-sm">
                            <div class="card-body p-4 gap-1 text-center">
                                <h4 class="font-bold text-sm leading-tight h-8 line-clamp-2">{{ $product->name }}</h4>
                                <span class="text-primary font-black">₹ {{ number_format($product->base_price, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Cart -->
        <div class="col-span-3 bg-base-100 rounded-2xl shadow-sm border border-base-300 overflow-hidden flex flex-col">
            <div class="p-4 border-b border-base-300 bg-base-200/30 flex justify-between items-center">
                <h3 class="font-black text-lg">Cart</h3>
                <div class="badge badge-outline badge-sm uppercase">{{ $selectedTable ? 'Dine-in' : 'Takeaway' }}</div>
            </div>
            <div class="flex-grow overflow-y-auto p-4">
                @foreach($cart as $id => $item)
                    <div class="flex items-center gap-3 mb-4">
                        <div class="flex-grow">
                            <h5 class="text-sm font-bold">{{ $item['name'] }}</h5>
                            <span class="text-xs opacity-50">₹ {{ number_format($item['price'], 2) }} × {{ $item['quantity'] }}</span>
                        </div>
                        <div class="flex items-center bg-base-200 rounded-lg p-1 font-black text-sm px-2">{{ $item['quantity'] }}</div>
                    </div>
                @endforeach
            </div>
            <div class="p-4 bg-base-200/50 border-t border-base-300 space-y-4">
                <div class="flex justify-between text-xl font-black">
                    <span>Total</span>
                    <span>₹ {{ number_format($total, 2) }}</span>
                </div>
                <button wire:click="placeOrder" class="btn btn-primary btn-block btn-lg shadow-lg {{ empty($cart) ? 'btn-disabled' : '' }}">Confirm Order</button>
            </div>
        </div>
    </div>
</div>
