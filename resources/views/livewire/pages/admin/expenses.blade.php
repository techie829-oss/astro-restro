<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Expense;

new #[Layout('layouts.app')] class extends Component {
    public $category = 'Inventory';
    public $amount;
    public $date;
    public $reference_number;
    public $notes;
    public $editingExpense = null;

    public function mount() {
        $this->date = now()->format('Y-m-d');
    }

    public function save() {
        $this->validate([
            'category' => 'required',
            'amount' => 'required|numeric|min:0',
            'date' => 'required|date',
        ]);

        $data = [
            'category' => $this->category,
            'amount' => $this->amount,
            'date' => $this->date,
            'reference_number' => $this->reference_number,
            'notes' => $this->notes,
        ];

        if ($this->editingExpense) {
            $this->editingExpense->update($data);
            $message = 'Expense updated!';
        } else {
            Expense::create($data);
            $message = 'Expense recorded!';
        }

        $this->reset(['amount', 'reference_number', 'notes', 'editingExpense']);
        $this->dispatch('notify', ['message' => $message, 'type' => 'success']);
    }

    public function edit($id) {
        $this->editingExpense = Expense::find($id);
        $this->category = $this->editingExpense->category;
        $this->amount = $this->editingExpense->amount;
        $this->date = $this->editingExpense->date->format('Y-m-d');
        $this->reference_number = $this->editingExpense->reference_number;
        $this->notes = $this->editingExpense->notes;
    }

    public function delete($id) {
        Expense::find($id)->delete();
        $this->dispatch('notify', ['message' => 'Expense deleted!', 'type' => 'error']);
    }

    public function with() {
        return [
            'expenses' => Expense::latest()->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-3xl font-black text-primary italic uppercase tracking-tighter">Expense Tracker</h2>
        <button onclick="expense_modal.showModal()" class="btn btn-primary btn-sm rounded-xl font-black italic shadow-lg" wire:click="$set('editingExpense', null)">+ RECORD EXPENSE</button>
    </div>

    <!-- Expenses Table -->
    <div class="card bg-base-100 shadow-2xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200 uppercase text-[10px] tracking-widest opacity-50">
                        <th>Date</th>
                        <th>Category</th>
                        <th>Ref #</th>
                        <th>Amount</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $exp)
                        <tr class="font-bold">
                            <td>{{ $exp->date->format('d M, Y') }}</td>
                            <td>
                                <div class="badge badge-outline badge-sm font-black uppercase tracking-tighter">{{ $exp->category }}</div>
                            </td>
                            <td class="opacity-50 text-xs">{{ $exp->reference_number ?? 'N/A' }}</td>
                            <td class="text-error font-black italic">₹ {{ number_format($exp->amount, 2) }}</td>
                            <td class="text-right">
                                <button wire:click="edit({{ $exp->id }})" onclick="expense_modal.showModal()" class="btn btn-ghost btn-xs text-info font-black italic">EDIT</button>
                                <button wire:click="delete({{ $exp->id }})" wire:confirm="Delete this expense record?" class="btn btn-ghost btn-xs text-error font-black italic">DELETE</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-20 opacity-30 italic font-black">No expenses recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Expense Modal -->
    <dialog id="expense_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl">
            <h3 class="font-black text-xl mb-6 text-primary italic uppercase">{{ $editingExpense ? 'Edit Expense' : 'Record New Expense' }}</h3>
            <form wire:submit.prevent="save" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-control">
                        <x-input-label value="Date" />
                        <input type="date" wire:model="date" class="input input-bordered rounded-xl font-bold italic w-full" />
                    </div>
                    <div class="form-control">
                        <x-input-label value="Category" />
                        <select wire:model="category" class="select select-bordered rounded-xl font-bold w-full">
                            <option value="Inventory">Inventory</option>
                            <option value="Salary">Staff Salary</option>
                            <option value="Rent">Rent</option>
                            <option value="Utilities">Utilities (Elect/Water)</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Marketing">Marketing</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="form-control">
                        <x-input-label value="Amount (₹)" />
                        <x-text-input type="number" step="0.01" wire:model="amount" placeholder="0.00" class="rounded-xl" />
                    </div>
                    <div class="form-control">
                        <x-input-label value="Reference #" />
                        <x-text-input wire:model="reference_number" placeholder="Bill/Invoce No." class="rounded-xl" />
                    </div>
                </div>

                <div class="form-control">
                    <x-input-label value="Notes" />
                    <textarea wire:model="notes" class="textarea textarea-bordered h-24 rounded-xl" placeholder="Additional details..."></textarea>
                </div>

                <div class="modal-action border-t border-base-300 pt-4">
                    <button type="button" onclick="expense_modal.close()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary px-12 rounded-xl font-black italic">
                        {{ $editingExpense ? 'UPDATE RECORD' : 'SAVE EXPENSE' }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
