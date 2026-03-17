<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Product;
use App\Models\Category;
use App\Models\TaxRate;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component {
    use WithFileUploads;

    public $name = '';
    public $category_id = '';
    public $tax_rate_id = '';
    public $base_price = '';
    public $is_veg = true;
    public $image;
    public $editingProduct = null;

    public function save() {
        $this->validate([
            'name' => 'required|min:3',
            'category_id' => 'required|exists:categories,id',
            'tax_rate_id' => 'nullable|exists:tax_rates,id',
            'base_price' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:1024',
        ]);

        $data = [
            'name' => $this->name,
            'slug' => Str::slug($this->name),
            'category_id' => $this->category_id,
            'tax_rate_id' => $this->tax_rate_id ?: null,
            'base_price' => $this->base_price,
            'is_veg' => $this->is_veg,
        ];

        if ($this->image) {
            $data['image'] = $this->image->store('products', 'public');
        }

        if ($this->editingProduct) {
            $this->editingProduct->update($data);
            $message = 'Product updated successfully!';
        } else {
            Product::create($data);
            $message = 'Product added to catalog!';
        }

        $this->reset(['name', 'category_id', 'tax_rate_id', 'base_price', 'is_veg', 'image', 'editingProduct']);
        $this->dispatch('notify', ['message' => $message, 'type' => 'success']);
    }

    public function edit($id) {
        $this->editingProduct = Product::find($id);
        $this->name = $this->editingProduct->name;
        $this->category_id = $this->editingProduct->category_id;
        $this->tax_rate_id = $this->editingProduct->tax_rate_id;
        $this->base_price = $this->editingProduct->base_price;
        $this->is_veg = $this->editingProduct->is_veg;
    }

    public function delete($id) {
        Product::find($id)->delete();
        $this->dispatch('notify', ['message' => 'Product removed!', 'type' => 'error']);
    }

    public function with() {
        return [
            'products' => Product::with(['category', 'taxRate'])->latest()->get(),
            'categories' => Category::all(),
            'taxRates' => TaxRate::all(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-black text-primary">Global Product Catalog</h2>
        <button onclick="product_modal.showModal()" class="btn btn-primary btn-sm rounded-lg" wire:click="$set('editingProduct', null)">+ Add Product</button>
    </div>

    <!-- Products Table -->
    <div class="card bg-base-100 shadow-xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200 uppercase text-xs">
                        <th>Product</th>
                        <th>Category</th>
                        <th>Tax</th>
                        <th>Base Price</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="avatar">
                                        <div class="mask mask-squircle w-12 h-12 bg-base-200">
                                            @if($product->image)
                                                <img src="{{ asset('storage/' . $product->image) }}" />
                                            @else
                                                <div class="flex items-center justify-center h-full opacity-20 italic text-[10px]">No Img</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-black flex items-center gap-2">
                                            {{ $product->name }}
                                            <div class="w-2 h-2 rounded-full {{ $product->is_veg ? 'bg-green-500' : 'bg-red-500' }}"></div>
                                        </div>
                                        <div class="text-xs opacity-50">{{ $product->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-ghost font-bold">{{ $product->category->name }}</span></td>
                            <td><span class="badge badge-outline badge-sm">{{ $product->taxRate->name ?? 'No Tax' }}</span></td>
                            <td class="font-black text-primary">₹ {{ number_format($product->base_price, 2) }}</td>
                            <td class="text-right space-x-2">
                                <button wire:click="edit({{ $product->id }})" onclick="product_modal.showModal()" class="btn btn-ghost btn-xs text-info font-bold">Edit</button>
                                <button wire:click="delete({{ $product->id }})" wire:confirm="Remove product from catalog?" class="btn btn-ghost btn-xs text-error font-bold">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-16 opacity-50 italic font-bold">Catalog is empty. Add your first dish!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Product Modal -->
    <dialog id="product_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl max-w-2xl">
            <h3 class="font-black text-xl mb-6 text-primary">{{ $editingProduct ? 'Update Product' : 'Add New Dish' }}</h3>
            <form wire:submit.prevent="save" class="grid grid-cols-2 gap-4">
                <div class="form-control col-span-2">
                    <x-input-label value="Product Name" />
                    <x-text-input wire:model="name" placeholder="e.g. Butter Chicken Full" />
                    @error('name') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Category" />
                    <select wire:model="category_id" class="select select-bordered w-full">
                        <option value="">Select Category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Tax Rate" />
                    <select wire:model="tax_rate_id" class="select select-bordered w-full">
                        <option value="">No Tax</option>
                        @foreach($taxRates as $tax)
                            <option value="{{ $tax->id }}">{{ $tax->name }} ({{ $tax->percentage }}%)</option>
                        @endforeach
                    </select>
                    @error('tax_rate_id') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Base Price (₹)" />
                    <x-text-input type="number" step="0.01" wire:model="base_price" placeholder="0.00" />
                    @error('base_price') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Dietary Type" />
                    <div class="flex gap-4 items-center h-full mt-2">
                        <label class="label cursor-pointer gap-2">
                            <input type="radio" wire:model="is_veg" value="1" class="radio radio-success" />
                            <span class="label-text font-bold text-success">Veg</span>
                        </label>
                        <label class="label cursor-pointer gap-2">
                            <input type="radio" wire:model="is_veg" value="0" class="radio radio-error" />
                            <span class="label-text font-bold text-error">Non-Veg</span>
                        </label>
                    </div>
                </div>

                <div class="form-control col-span-2">
                    <x-input-label value="Product Image" />
                    <input type="file" wire:model="image" class="file-input file-input-bordered w-full" />
                    @error('image') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="modal-action col-span-2">
                    <button type="button" onclick="product_modal.close()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary px-12" wire:loading.attr="disabled">
                        <span wire:loading class="loading loading-spinner loading-xs"></span>
                        {{ $editingProduct ? 'Update Product' : 'Add to Catalog' }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
