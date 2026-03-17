<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Branch;
use Illuminate\Support\Str;

new #[Layout('layouts.app')] class extends Component {
    public $name = '';
    public $phone = '';
    public $email = '';
    public $address = '';
    public $gst_number = '';
    public $is_active = true;
    public $editingBranch = null;

    public function save() {
        $this->validate([
            'name' => 'required|min:3',
            'phone' => 'required|numeric',
            'email' => 'nullable|email',
        ]);

        $data = [
            'name' => $this->name,
            'slug' => Str::slug($this->name),
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'gst_number' => $this->gst_number,
            'is_active' => $this->is_active,
        ];

        if ($this->editingBranch) {
            $this->editingBranch->update($data);
            $message = 'Branch updated!';
        } else {
            Branch::create($data);
            $message = 'New branch added!';
        }

        $this->reset(['name', 'phone', 'email', 'address', 'gst_number', 'is_active', 'editingBranch']);
        $this->dispatch('notify', ['message' => $message, 'type' => 'success']);
    }

    public function edit($id) {
        $this->editingBranch = Branch::find($id);
        $this->name = $this->editingBranch->name;
        $this->phone = $this->editingBranch->phone;
        $this->email = $this->editingBranch->email;
        $this->address = $this->editingBranch->address;
        $this->gst_number = $this->editingBranch->gst_number;
        $this->is_active = $this->editingBranch->is_active;
    }

    public function with() {
        return [
            'branches' => Branch::all(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-black text-accent">Branch Management</h2>
        <button onclick="branch_modal.showModal()" class="btn btn-accent btn-sm rounded-lg" wire:click="$set('editingBranch', null)">+ Add New Branch</button>
    </div>

    <!-- Branches Table -->
    <div class="card bg-base-100 shadow-xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200 uppercase text-xs">
                        <th>Branch Name</th>
                        <th>Contact</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branches as $branch)
                        <tr>
                            <td>
                                <div class="font-black text-lg">{{ $branch->name }}</div>
                                <div class="text-xs opacity-50 font-bold uppercase">{{ $branch->gst_number ?? 'No GST' }}</div>
                            </td>
                            <td>
                                <div class="text-sm font-bold">{{ $branch->phone }}</div>
                                <div class="text-xs opacity-50">{{ $branch->email }}</div>
                            </td>
                            <td class="max-w-xs truncate">{{ $branch->address }}</td>
                            <td>
                                <div class="badge {{ $branch->is_active ? 'badge-success' : 'badge-ghost' }} badge-sm font-bold uppercase">
                                    {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                </div>
                            </td>
                            <td class="text-right">
                                <button wire:click="edit({{ $branch->id }})" onclick="branch_modal.showModal()" class="btn btn-ghost btn-xs text-info font-bold">Manage</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 opacity-50 italic">No branches found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Branch Modal -->
    <dialog id="branch_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl max-w-2xl">
            <h3 class="font-black text-xl mb-6 text-accent">{{ $editingBranch ? 'Update Branch' : 'Add New Outlet' }}</h3>
            <form wire:submit.prevent="save" class="grid grid-cols-2 gap-4">
                <div class="form-control col-span-2">
                    <x-input-label value="Branch Name" />
                    <x-text-input wire:model="name" placeholder="e.g. Indiranagar Outlet" />
                    @error('name') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Phone Number" />
                    <x-text-input wire:model="phone" placeholder="98XXXXXXXX" />
                    @error('phone') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Email (Optional)" />
                    <x-text-input type="email" wire:model="email" placeholder="branch@astrorestro.test" />
                    @error('email') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control col-span-2">
                    <x-input-label value="Full Address" />
                    <textarea wire:model="address" class="textarea textarea-bordered h-24" placeholder="Street, City, Pincode..."></textarea>
                </div>

                <div class="form-control">
                    <x-input-label value="GST Number" />
                    <x-text-input wire:model="gst_number" placeholder="29XXXXX..." />
                </div>

                <div class="form-control">
                    <x-input-label value="Status" />
                    <label class="label cursor-pointer justify-start gap-4 h-full">
                        <input type="checkbox" wire:model="is_active" class="checkbox checkbox-accent" />
                        <span class="label-text font-bold">Branch is Operational</span>
                    </label>
                </div>

                <div class="modal-action col-span-2 border-t border-base-300 pt-4 mt-2">
                    <button type="button" onclick="branch_modal.close()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-accent px-12">
                        {{ $editingBranch ? 'Update Changes' : 'Create Branch' }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
