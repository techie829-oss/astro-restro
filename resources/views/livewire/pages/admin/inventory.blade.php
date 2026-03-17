<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\InventoryItem;

new #[Layout('layouts.app')] class extends Component {
    public $name = '';
    public $unit = 'kg';
    public $current_stock = 0;
    public $low_stock_threshold = 5;
    public $editingItem = null;

    public function save() {
        $this->validate([
            'name' => 'required|min:2',
            'unit' => 'required',
            'current_stock' => 'required|numeric|min:0',
        ]);

        if ($this->editingItem) {
            $this->editingItem->update([
                'name' => $this->name,
                'unit' => $this->unit,
                'current_stock' => $this->current_stock,
                'low_stock_threshold' => $this->low_stock_threshold,
            ]);
            $message = 'Inventory item updated!';
        } else {
            InventoryItem::create([
                'branch_id' => auth()->user()->branch_id,
                'name' => $this->name,
                'unit' => $this->unit,
                'current_stock' => $this->current_stock,
                'low_stock_threshold' => $this->low_stock_threshold,
            ]);
            $message = 'Raw material added to inventory!';
        }

        $this->reset(['name', 'unit', 'current_stock', 'low_stock_threshold', 'editingItem']);
        $this->dispatch('notify', ['message' => $message, 'type' => 'success']);
    }

    public function edit($id) {
        $this->editingItem = InventoryItem::find($id);
        $this->name = $this->editingItem->name;
        $this->unit = $this->editingItem->unit;
        $this->current_stock = $this->editingItem->current_stock;
        $this->low_stock_threshold = $this->editingItem->low_stock_threshold;
    }

    public function with() {
        return [
            'items' => InventoryItem::latest()->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-black text-primary italic underline decoration-accent">Raw Materials & Stock</h2>
        <button onclick="inventory_modal.showModal()" class="btn btn-primary btn-sm rounded-lg" wire:click="$set('editingItem', null)">+ Add Material</button>
    </div>

    <!-- Inventory Table -->
    <div class="card bg-base-100 shadow-xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200">
                        <th>Material Name</th>
                        <th>Current Stock</th>
                        <th>Unit</th>
                        <th>Alert Level</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr class="{{ $item->current_stock <= $item->low_stock_threshold ? 'bg-error/5 text-error' : '' }}">
                            <td class="font-bold">{{ $item->name }}</td>
                            <td class="font-black text-lg">
                                {{ number_format($item->current_stock, 2) }}
                                @if($item->current_stock <= $item->low_stock_threshold)
                                    <div class="badge badge-error badge-xs ml-2 animate-pulse">LOW</div>
                                @endif
                            </td>
                            <td><span class="badge badge-ghost font-bold uppercase">{{ $item->unit }}</span></td>
                            <td>{{ $item->low_stock_threshold }} {{ $item->unit }}</td>
                            <td class="text-right">
                                <button wire:click="edit({{ $item->id }})" onclick="inventory_modal.showModal()" class="btn btn-ghost btn-xs text-info font-bold">Adjust</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 opacity-50 italic">No inventory items found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Inventory Modal -->
    <dialog id="inventory_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl">
            <h3 class="font-black text-xl mb-6 text-primary italic">{{ $editingItem ? 'Adjust Stock' : 'New Raw Material' }}</h3>
            <form wire:submit.prevent="save" class="space-y-4">
                <div class="form-control">
                    <x-input-label value="Material Name" />
                    <x-text-input wire:model="name" placeholder="e.g. Milk, Cheese, Pizza Base" />
                    @error('name') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="form-control">
                        <x-input-label value="Measurement Unit" />
                        <select wire:model="unit" class="select select-bordered w-full">
                            <option value="kg">Kilograms (kg)</option>
                            <option value="gms">Grams (gms)</option>
                            <option value="ltr">Liters (ltr)</option>
                            <option value="ml">Milliliters (ml)</option>
                            <option value="pcs">Pieces (pcs)</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <x-input-label value="Opening Stock" />
                        <x-text-input type="number" step="0.001" wire:model="current_stock" />
                    </div>
                </div>

                <div class="form-control">
                    <x-input-label value="Low Stock Alert Level" />
                    <x-text-input type="number" step="0.001" wire:model="low_stock_threshold" placeholder="Threshold to show warning" />
                </div>

                <div class="modal-action border-t border-base-300 pt-4">
                    <button type="button" onclick="inventory_modal.close()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary px-12">
                        {{ $editingItem ? 'Update Stock' : 'Add Material' }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
