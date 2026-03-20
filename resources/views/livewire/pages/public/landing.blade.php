<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Branch;
use Illuminate\Support\Facades\Session;

new #[Layout('layouts.public')] class extends Component {
    public function selectBranch($id) {
        $branch = Branch::findOrFail($id);
        Session::put('selected_branch_id', $branch->id);
        Session::put('selected_branch_name', $branch->name);
        
        return redirect()->to('/menu/' . $branch->slug);
    }

    public function with() {
        return [
            'branches' => Branch::where('is_active', true)->get(),
        ];
    }
}; ?>

<div class="min-h-screen flex flex-col bg-base-100">
    <!-- Hero Section -->
    <div class="hero min-h-[70vh] bg-base-200 border-b border-base-300 relative overflow-hidden">
        <div class="absolute inset-0 opacity-5 pointer-events-none">
            <div class="grid grid-cols-6 gap-4 p-4">
                @for($i=0; $i<24; $i++) <div class="text-4xl">🍕</div> <div class="text-4xl">🍔</div> <div class="text-4xl">🍜</div> @endfor
            </div>
        </div>
        <div class="hero-content text-center relative z-10">
            <div class="max-w-4xl">
                <div class="badge badge-primary font-black px-4 py-3 mb-6 animate-bounce">PREMIUM DINING</div>
                <h1 class="text-7xl md:text-8xl font-black tracking-tighter mb-8 italic">Taste the <span class="text-primary text-outline">Difference.</span></h1>
                <p class="py-6 text-2xl opacity-70 font-bold max-w-2xl mx-auto leading-relaxed">Artisanal flavors, multiple locations, one unforgettable experience. Choose your nearest hub to start.</p>
                
                <div class="flex justify-center gap-4 mt-8">
                    <a href="{{ route('public.book') }}" wire:navigate class="btn btn-primary btn-lg rounded-2xl font-black italic shadow-xl">BOOK A TABLE →</a>
                </div>
                
                <!-- Branch Selection Grid -->
                <div class="mt-16">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        @foreach($branches as $branch)
                            <div 
                                wire:click="selectBranch({{ $branch->id }})"
                                class="card bg-base-100 shadow-2xl border border-base-300 hover:border-primary cursor-pointer transition-all duration-500 hover:-translate-y-3 group overflow-hidden">
                                <div class="h-2 bg-primary w-0 group-hover:w-full transition-all duration-500"></div>
                                <div class="card-body p-8 text-left">
                                    <div class="flex justify-between items-start">
                                        <h2 class="card-title font-black text-3xl group-hover:text-primary transition-colors italic tracking-tight">{{ $branch->name }}</h2>
                                        <div class="badge badge-success badge-sm font-black px-3">OPEN</div>
                                    </div>
                                    <p class="text-sm opacity-60 font-medium mt-4 line-clamp-2 leading-relaxed italic">{{ $branch->address }}</p>
                                    <div class="card-actions justify-end mt-8 border-t border-base-200 pt-6">
                                        <span class="text-xs font-black uppercase opacity-40 group-hover:opacity-100 group-hover:text-primary transition-all tracking-widest">Explore Menu →</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features -->
    <div class="py-24 px-4 sm:px-12 bg-base-100 border-t border-base-300">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-16">
                <div class="group text-center">
                    <div class="w-20 h-20 bg-primary/10 rounded-[2.5rem] flex items-center justify-center mx-auto text-4xl mb-8 group-hover:rotate-12 transition-transform duration-500">🏬</div>
                    <h3 class="text-2xl font-black italic uppercase">Hyper-Local</h3>
                    <p class="opacity-60 font-bold mt-4 leading-relaxed italic">Directly linked to your nearest branch for the freshest preparation.</p>
                </div>
                <div class="group text-center">
                    <div class="w-20 h-20 bg-secondary/10 rounded-[2.5rem] flex items-center justify-center mx-auto text-4xl mb-8 group-hover:-rotate-12 transition-transform duration-500">💳</div>
                    <h3 class="text-2xl font-black italic uppercase">Safe Checkout</h3>
                    <p class="opacity-60 font-bold mt-4 leading-relaxed italic">Encrypted payments and secure transaction protocols for every order.</p>
                </div>
                <div class="group text-center">
                    <div class="w-20 h-20 bg-accent/10 rounded-[2.5rem] flex items-center justify-center mx-auto text-4xl mb-8 group-hover:rotate-12 transition-transform duration-500">⚡</div>
                    <h3 class="text-2xl font-black italic uppercase">Instant Prep</h3>
                    <p class="opacity-60 font-bold mt-4 leading-relaxed italic">Orders go straight to the kitchen KDS for immediate processing.</p>
                </div>
            </div>
        </div>
    </div>
</div>
