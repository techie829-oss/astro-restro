<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\TaxRate;

new #[Layout('layouts.app')] class extends Component {
    public $name = '';
    public $percentage = '';
    public $is_active = true;
    public $editingTax = null;

    public function save() {
        $this->validate([
            'name' => 'required|min:2',
            'percentage' => 'required|numeric|min:0|max:100',
        ]);

        if ($this->editingTax) {
            $this->editingTax->update([
                'name' => $this->name,
                'percentage' => $this->percentage,
                'is_active' => $this->is_active,
            ]);
            $message = 'Tax rate updated!';
        } else {
            TaxRate::create([
                'name' => $this->name,
                'percentage' => $this->percentage,
                'is_active' => $this->is_active,
            ]);
            $message = 'New tax rate added!';
        }

        $this->reset(['name', 'percentage', 'is_active', 'editingTax']);
        $this->dispatch('notify', ['message' => $message, 'type' => 'success']);
    }

    public function edit($id) {
        $this->editingTax = TaxRate::find($id);
        $this->name = $this->editingTax->name;
        $this->percentage = $this->editingTax->percentage;
        $this->is_active = $this->editingTax->is_active;
    }

    public function with() {
        return [
            'taxRates' => TaxRate::all(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-black text-secondary">Tax Configurations</h2>
        <button onclick="tax_modal.showModal()" class="btn btn-secondary btn-sm rounded-lg" wire:click="$set('editingTax', null)">+ Add Tax Rate</button>
    </div>

    <!-- Tax Rates Table -->
    <div class="card bg-base-100 shadow-xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200">
                        <th>Tax Name</th>
                        <th>Percentage</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($taxRates as $tax)
                        <tr>
                            <td class="font-bold">{{ $tax->name }}</td>
                            <td>
                                <div class="badge badge-outline font-black">{{ $tax->percentage }}%</div>
                            </td>
                            <td>
                                <div class="badge {{ $tax->is_active ? 'badge-success' : 'badge-ghost' }} badge-sm font-bold uppercase">
                                    {{ $tax->is_active ? 'Active' : 'Inactive' }}
                                </div>
                            </td>
                            <td class="text-right">
                                <button wire:click="edit({{ $tax->id }})" onclick="tax_modal.showModal()" class="btn btn-ghost btn-xs text-info">Edit</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-10 opacity-50 italic">No tax rates defined.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tax Modal -->
    <dialog id="tax_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl">
            <h3 class="font-black text-xl mb-6 text-secondary">{{ $editingTax ? 'Edit Tax Rate' : 'New Tax Rate' }}</h3>
            <form wire:submit.prevent="save" class="space-y-4">
                <div class="form-control">
                    <x-input-label value="Tax Name" />
                    <x-text-input wire:model="name" placeholder="e.g. GST 5%, Service Tax" />
                    @error('name') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Percentage (%)" />
                    <x-text-input type="number" step="0.01" wire:model="percentage" placeholder="0.00" />
                    @error('percentage') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <label class="label cursor-pointer justify-start gap-4">
                        <input type="checkbox" wire:model="is_active" class="checkbox checkbox-secondary" />
                        <span class="label-text font-bold uppercase text-xs">Tax is Active</span>
                    </label>
                </div>

                <div class="modal-action">
                    <button type="button" onclick="tax_modal.close()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-secondary px-8">
                        {{ $editingTax ? 'Update' : 'Create' }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
