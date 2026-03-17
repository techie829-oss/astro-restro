<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Category;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component {
    use WithFileUploads;

    public $name = '';
    public $image;
    public $is_active = true;
    public $editingCategory = null;

    public function save() {
        $this->validate([
            'name' => 'required|min:3|unique:categories,name,' . ($this->editingCategory->id ?? ''),
            'image' => 'nullable|image|max:1024',
        ]);

        $data = [
            'name' => $this->name,
            'slug' => Str::slug($this->name),
            'is_active' => $this->is_active,
        ];

        if ($this->image) {
            $data['image'] = $this->image->store('categories', 'public');
        }

        if ($this->editingCategory) {
            $this->editingCategory->update($data);
            $message = 'Category updated successfully!';
        } else {
            Category::create($data);
            $message = 'Category created successfully!';
        }

        $this->reset(['name', 'image', 'is_active', 'editingCategory']);
        $this->dispatch('notify', ['message' => $message, 'type' => 'success']);
    }

    public function edit($id) {
        $this->editingCategory = Category::find($id);
        $this->name = $this->editingCategory->name;
        $this->is_active = $this->editingCategory->is_active;
    }

    public function delete($id) {
        Category::find($id)->delete();
        $this->dispatch('notify', ['message' => 'Category deleted!', 'type' => 'error']);
    }

    public function with() {
        return [
            'categories' => Category::latest()->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-black">Menu Categories</h2>
        <button onclick="category_modal.showModal()" class="btn btn-primary btn-sm rounded-lg" wire:click="$set('editingCategory', null)">+ Add New</button>
    </div>

    <!-- Categories Table -->
    <div class="card bg-base-100 shadow-xl border border-base-300">
        <div class="overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr class="bg-base-200">
                        <th>Image</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Products</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>
                                <div class="avatar">
                                    <div class="mask mask-squircle w-10 h-10 bg-base-200">
                                        @if($category->image)
                                            <img src="{{ asset('storage/' . $category->image) }}" />
                                        @else
                                            <div class="flex items-center justify-center h-full opacity-20 italic text-[10px]">No Img</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="font-bold">{{ $category->name }}</td>
                            <td>
                                <div class="badge {{ $category->is_active ? 'badge-success' : 'badge-ghost' }} badge-sm font-bold uppercase">
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </div>
                            </td>
                            <td><span class="badge badge-outline badge-sm">{{ $category->products_count ?? 0 }} items</span></td>
                            <td class="text-right space-x-2">
                                <button wire:click="edit({{ $category->id }})" onclick="category_modal.showModal()" class="btn btn-ghost btn-xs text-info">Edit</button>
                                <button wire:click="delete({{ $category->id }})" wire:confirm="Are you sure?" class="btn btn-ghost btn-xs text-error">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 opacity-50 italic">No categories found. Start by adding one!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Category Modal -->
    <dialog id="category_modal" class="modal" wire:ignore.self>
        <div class="modal-box bg-base-100 border border-base-300 shadow-2xl">
            <h3 class="font-black text-xl mb-6">{{ $editingCategory ? 'Edit Category' : 'Add New Category' }}</h3>
            <form wire:submit.prevent="save" class="space-y-4">
                <div class="form-control">
                    <x-input-label value="Category Name" />
                    <x-text-input wire:model="name" placeholder="e.g. Italian, Drinks, Deserts" />
                    @error('name') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <x-input-label value="Category Image" />
                    <input type="file" wire:model="image" class="file-input file-input-bordered w-full" />
                    @error('image') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="form-control">
                    <label class="label cursor-pointer justify-start gap-4">
                        <input type="checkbox" wire:model="is_active" class="checkbox checkbox-primary" />
                        <span class="label-text font-bold uppercase text-xs">Category is Active</span>
                    </label>
                </div>

                <div class="modal-action">
                    <button type="button" onclick="category_modal.close()" class="btn btn-ghost">Cancel</button>
                    <button type="submit" class="btn btn-primary px-8" wire:loading.attr="disabled">
                        <span wire:loading class="loading loading-spinner loading-xs"></span>
                        {{ $editingCategory ? 'Update' : 'Save' }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</div>
