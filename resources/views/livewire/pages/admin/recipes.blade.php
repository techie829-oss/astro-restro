<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Product;
use App\Models\InventoryItem;
use App\Models\Recipe;

new #[Layout('layouts.app')] class extends Component {
    public $selectedProduct = null;
    public $inventory_item_id = '';
    public $quantity_required = '';

    public function selectProduct($id) {
        $this->selectedProduct = Product::with('category')->find($id);
        $this->reset(['inventory_item_id', 'quantity_required']);
    }

    public function addIngredient() {
        $this->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_required' => 'required|numeric|min:0.001',
        ]);

        Recipe::updateOrCreate(
            [
                'product_id' => $this->selectedProduct->id,
                'inventory_item_id' => $this->inventory_item_id
            ],
            ['quantity_required' => $this->quantity_required]
        );

        $this->reset(['inventory_item_id', 'quantity_required']);
        $this->dispatch('notify', ['message' => 'Ingredient added to recipe!', 'type' => 'success']);
    }

    public function removeIngredient($id) {
        Recipe::find($id)->delete();
        $this->dispatch('notify', ['message' => 'Ingredient removed!', 'type' => 'error']);
    }

    public function with() {
        return [
            'products' => Product::with('category')->get(),
            'inventoryItems' => InventoryItem::all(),
            'currentRecipe' => $this->selectedProduct ? Recipe::with('inventoryItem')->where('product_id', $this->selectedProduct->id)->get() : [],
        ];
    }
}; ?>

<div class="grid grid-cols-12 gap-8">
    <div class="col-span-12">
        <h2 class="text-3xl font-black text-secondary italic">Recipe Builder (BOM)</h2>
        <p class="opacity-50 text-xs font-bold uppercase tracking-widest mt-1">Map Finished Products to Raw Materials</p>
    </div>

    <!-- Product Selection List -->
    <div class="col-span-4 space-y-4">
        <div class="card bg-base-100 shadow-xl border border-base-300 overflow-hidden h-[70vh] flex flex-col">
            <div class="p-4 bg-base-200/50 border-b border-base-300">
                <h3 class="font-bold text-sm uppercase opacity-50">Select Finished Product</h3>
            </div>
            <div class="flex-grow overflow-y-auto p-2 space-y-1">
                @foreach($products as $product)
                    <button 
                        wire:click="selectProduct({{ $product->id }})"
                        class="w-full flex items-center gap-3 p-3 rounded-xl transition-all {{ $selectedProduct && $selectedProduct->id == $product->id ? 'bg-secondary text-secondary-content shadow-lg ring-4 ring-secondary/20' : 'hover:bg-base-200' }}">
                        <div class="avatar placeholder">
                            <div class="bg-base-300 text-base-content rounded-lg w-8 h-8 font-black text-[10px]">
                                {{ substr($product->name, 0, 2) }}
                            </div>
                        </div>
                        <div class="text-left">
                            <div class="font-bold text-sm leading-tight">{{ $product->name }}</div>
                            <div class="text-[10px] opacity-50 font-bold uppercase">{{ $product->category->name }}</div>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Recipe Mapping Area -->
    <div class="col-span-8">
        @if($selectedProduct)
            <div class="card bg-base-100 shadow-xl border border-base-300">
                <div class="card-body">
                    <div class="flex justify-between items-start mb-8">
                        <div>
                            <h3 class="font-black text-2xl text-secondary">{{ $selectedProduct->name }}</h3>
                            <div class="badge badge-outline font-bold mt-1">Recipe Ingredients</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] opacity-50 font-bold uppercase">Base Price</div>
                            <div class="text-xl font-black">₹ {{ number_format($selectedProduct->base_price, 2) }}</div>
                        </div>
                    </div>

                    <!-- Add Ingredient Form -->
                    <form wire:submit.prevent="addIngredient" class="bg-base-200/50 p-6 rounded-2xl border border-base-300 mb-8 grid grid-cols-12 gap-4 items-end">
                        <div class="col-span-6 form-control">
                            <x-input-label value="Select Raw Material" />
                            <select wire:model="inventory_item_id" class="select select-bordered w-full rounded-xl">
                                <option value="">-- Select Ingredient --</option>
                                @foreach($inventoryItems as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-4 form-control">
                            <x-input-label value="Qty Required" />
                            <x-text-input type="number" step="0.001" wire:model="quantity_required" placeholder="0.00" class="rounded-xl" />
                        </div>
                        <div class="col-span-2">
                            <button type="submit" class="btn btn-secondary btn-block rounded-xl">Add</button>
                        </div>
                    </form>

                    <!-- Recipe Table -->
                    <div class="overflow-x-auto">
                        <table class="table table-zebra w-full">
                            <thead>
                                <tr class="text-[10px] opacity-50 uppercase tracking-widest">
                                    <th>Ingredient</th>
                                    <th>Qty Required</th>
                                    <th>Current Stock</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($currentRecipe as $recipe)
                                    <tr>
                                        <td class="font-bold text-sm">{{ $recipe->inventoryItem->name }}</td>
                                        <td class="font-black text-primary">{{ number_format($recipe->quantity_required, 3) }} {{ $recipe->inventoryItem->unit }}</td>
                                        <td>
                                            <div class="badge badge-ghost badge-sm font-bold opacity-50">{{ number_format($recipe->inventoryItem->current_stock, 2) }} left</div>
                                        </td>
                                        <td class="text-right">
                                            <button wire:click="removeIngredient({{ $recipe->id }})" class="btn btn-ghost btn-circle btn-xs text-error">×</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-10 opacity-30 italic font-bold">No ingredients mapped for this dish yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="flex flex-col items-center justify-center h-full opacity-20 py-20 italic font-black text-2xl gap-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                Select a product from the left to manage its recipe.
            </div>
        @endif
    </div>
</div>
