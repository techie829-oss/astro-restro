<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Session;

new #[Layout('layouts.public')] class extends Component {
    public $branch;
    public $activeCategory = null;
    public $cart = [];
    public $total = 0;

    public function mount($slug) {
        $this->branch = Branch::where('slug', $slug)->firstOrFail();
        $this->cart = Session::get('public_cart', []);
        $this->calculateTotal();
    }

    public function selectCategory($id) {
        $this->activeCategory = $id;
    }

    public function addToCart($productId) {
        $product = Product::findOrFail($productId);
        
        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['quantity']++;
        } else {
            $this->cart[$productId] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->getPriceForBranch($this->branch->id),
                'quantity' => 1,
                'image' => $product->image,
            ];
        }

        $this->saveCart();
    }

    public function updateQuantity($productId, $action) {
        if (!isset($this->cart[$productId])) return;

        if ($action === 'increase') {
            $this->cart[$productId]['quantity']++;
        } elseif ($action === 'decrease' && $this->cart[$productId]['quantity'] > 1) {
            $this->cart[$productId]['quantity']--;
        } else {
            unset($this->cart[$productId]);
        }

        $this->saveCart();
    }

    private function saveCart() {
        Session::put('public_cart', $this->cart);
        $this->calculateTotal();
        $this->dispatch('notify', ['message' => 'Cart updated!', 'type' => 'success']);
    }

    private function calculateTotal() {
        $this->total = collect($this->cart)->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    public function with() {
        $productsQuery = Product::query();
        
        if ($this->activeCategory) {
            $productsQuery->where('category_id', $this->activeCategory);
        }

        return [
            'categories' => Category::where('is_active', true)->get(),
            'products' => $productsQuery->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-base-200">
    <!-- Menu Header -->
    <div class="bg-base-100 border-b border-base-300 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="/" wire:navigate class="btn btn-ghost btn-sm font-black italic">← Back</a>
                <div class="divider divider-horizontal mx-0 h-8"></div>
                <div>
                    <h2 class="font-black text-lg leading-tight">{{ $branch->name }}</h2>
                    <p class="text-[10px] opacity-50 font-bold uppercase tracking-widest">{{ $branch->address }}</p>
                </div>
            </div>
            
            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="btn btn-primary gap-2 shadow-lg shadow-primary/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                    <span class="font-black">₹ {{ number_format($total, 2) }}</span>
                </div>
                <div tabindex="0" class="dropdown-content z-[1] card card-compact w-80 p-2 shadow-2xl bg-base-100 mt-4 border border-base-300">
                    <div class="card-body">
                        <h3 class="font-black text-lg border-b border-base-300 pb-2 italic">Your Basket</h3>
                        <div class="max-h-64 overflow-y-auto space-y-4 py-4">
                            @forelse($cart as $id => $item)
                                <div class="flex items-center gap-3">
                                    <div class="flex-grow">
                                        <div class="font-bold text-sm leading-tight">{{ $item['name'] }}</div>
                                        <div class="text-xs opacity-50 font-black">₹ {{ number_format($item['price'], 2) }}</div>
                                    </div>
                                    <div class="flex items-center gap-2 bg-base-200 rounded-lg p-1">
                                        <button wire:click="updateQuantity({{ $id }}, 'decrease')" class="btn btn-xs btn-ghost btn-square font-black">-</button>
                                        <span class="font-black text-xs px-1">{{ $item['quantity'] }}</span>
                                        <button wire:click="updateQuantity({{ $id }}, 'increase')" class="btn btn-xs btn-ghost btn-square font-black">+</button>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-8 opacity-30 italic font-bold">Basket is empty</div>
                            @endforelse
                        </div>
                        @if($total > 0)
                            <div class="border-t border-base-300 pt-4 flex justify-between items-center mb-4">
                                <span class="font-bold opacity-50 uppercase text-xs">Subtotal</span>
                                <span class="font-black text-xl text-primary italic">₹ {{ number_format($total, 2) }}</span>
                            </div>
                            <a href="{{ route('public.checkout', ['slug' => $branch->slug]) }}" wire:navigate class="btn btn-primary btn-block font-black italic rounded-xl">Secure Checkout →</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Strip -->
    <div class="bg-base-100 border-b border-base-300 overflow-x-auto no-scrollbar sticky top-16 z-30">
        <div class="max-w-7xl mx-auto px-4 py-3 flex gap-4">
            <button 
                wire:click="selectCategory(null)"
                class="btn btn-sm rounded-full px-6 {{ is_null($activeCategory) ? 'btn-primary shadow-md' : 'btn-ghost border-base-300' }}">
                All Dishes
            </button>
            @foreach($categories as $category)
                <button 
                    wire:click="selectCategory({{ $category->id }})"
                    class="btn btn-sm rounded-full px-6 {{ $activeCategory == $category->id ? 'btn-primary shadow-md' : 'btn-ghost border-base-300' }}">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Product Grid -->
    <div class="max-w-7xl mx-auto px-4 py-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
            @forelse($products as $product)
                <div class="card bg-base-100 shadow-sm hover:shadow-2xl transition-all duration-300 border border-base-300 group">
                    <figure class="aspect-video bg-base-200 relative overflow-hidden">
                        @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" class="object-cover w-full h-full group-hover:scale-110 transition-transform duration-700" />
                        @else
                            <div class="text-5xl opacity-20 group-hover:scale-125 transition-transform">🍲</div>
                        @endif
                        <div class="absolute top-3 left-3">
                            <div class="w-4 h-4 rounded-full border-2 border-white shadow-xl {{ $product->is_veg ? 'bg-green-500' : 'bg-red-500' }}"></div>
                        </div>
                    </figure>
                    <div class="card-body p-6">
                        <h2 class="card-title font-black text-xl group-hover:text-primary transition-colors leading-tight h-14 line-clamp-2 italic">{{ $product->name }}</h2>
                        <p class="text-sm opacity-60 line-clamp-2 h-10 mt-2 italic">Crafted with the finest ingredients and authentic spices.</p>
                        
                        <div class="card-actions justify-between items-center mt-8 pt-4 border-t border-base-200">
                            <span class="font-black text-2xl tracking-tighter italic text-primary">₹ {{ number_format($product->getPriceForBranch($branch->id), 2) }}</span>
                            <button 
                                wire:click="addToCart({{ $product->id }})"
                                class="btn btn-primary btn-md rounded-xl font-black italic shadow-lg shadow-primary/20 hover:scale-105 active:scale-95 transition-all px-8 uppercase">
                                ADD
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-32 text-center">
                    <div class="text-6xl mb-4">🍽️</div>
                    <h3 class="text-2xl font-black opacity-30 italic">No dishes available right now.</h3>
                </div>
            @endforelse
        </div>
    </div>
</div>
