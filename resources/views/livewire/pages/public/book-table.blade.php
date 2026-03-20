<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Branch;
use App\Models\Reservation;
use App\Services\FeatureManager;
use App\Services\SMSService;

new #[Layout('layouts.public')] class extends Component {
    public $branches;
    public $branch_id;
    public $customer_name;
    public $customer_phone;
    public $guests = 2;
    public $reservation_time;
    public $notes;

    // OTP Logic
    public $step = 1; // 1: Details, 2: OTP Verify
    public $otp_input = '';

    public function mount() {
        $featureManager = new FeatureManager();
        if (!$featureManager->isEnabled('pre_dine_in_booking')) {
            return redirect()->route('public.landing');
        }
        
        $this->branches = Branch::where('is_active', true)->get();
        $this->branch_id = session('selected_branch_id');
    }

    public function sendOtp() {
        $this->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_name' => 'required|min:3',
            'customer_phone' => 'required|numeric|digits:10',
            'guests' => 'required|integer|min:1',
            'reservation_time' => 'required|after:now',
        ]);

        SMSService::sendOTP($this->customer_phone);
        $this->step = 2;
        $this->dispatch('notify', ['message' => 'Verification code sent!', 'type' => 'info']);
    }

    public function verifyAndBook() {
        if (SMSService::verifyOTP($this->customer_phone, $this->otp_input)) {
            Reservation::create([
                'branch_id' => $this->branch_id,
                'customer_name' => $this->customer_name,
                'customer_phone' => $this->customer_phone,
                'guests' => $this->guests,
                'reservation_time' => $this->reservation_time,
                'notes' => $this->notes,
                'status' => 'pending'
            ]);

            $this->dispatch('notify', ['message' => 'Table booked! We will call to confirm.', 'type' => 'success']);
            return redirect()->route('public.landing');
        }

        $this->addError('otp_input', 'Incorrect code. Please check again.');
    }
}; ?>

<div class="min-h-screen bg-base-200 py-12 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="text-center mb-12">
            <div class="badge badge-secondary font-black px-4 py-3 mb-4 italic uppercase shadow-lg shadow-secondary/20">Reservation Desk</div>
            <h1 class="text-5xl font-black italic uppercase tracking-tighter text-primary">Book Your Spot</h1>
            <p class="opacity-50 font-bold uppercase text-xs tracking-widest mt-2">Skip the queue, arrive in style</p>
        </div>

        <div class="card bg-base-100 shadow-2xl border border-base-300 overflow-hidden">
            <div class="h-2 bg-primary w-full {{ $step == 2 ? 'bg-success' : '' }} transition-colors duration-500"></div>
            <div class="card-body p-10">
                @if($step == 1)
                    <form wire:submit.prevent="sendOtp" class="space-y-6 animate-in fade-in duration-300">
                        <div class="form-control">
                            <x-input-label value="Select Outlet" />
                            <select wire:model="branch_id" class="select select-bordered w-full rounded-2xl font-bold">
                                <option value="">-- Choose Branch --</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="form-control">
                                <x-input-label value="Your Name" />
                                <x-text-input wire:model="customer_name" placeholder="John Doe" class="rounded-xl" />
                                @error('customer_name') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                            <div class="form-control">
                                <x-input-label value="Phone Number" />
                                <x-text-input wire:model="customer_phone" placeholder="98XXXXXXXX" class="rounded-xl" />
                                @error('customer_phone') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="form-control">
                                <x-input-label value="Number of Guests" />
                                <x-text-input type="number" wire:model="guests" min="1" class="rounded-xl" />
                            </div>
                            <div class="form-control">
                                <x-input-label value="Date & Time" />
                                <input type="datetime-local" wire:model="reservation_time" class="input input-bordered rounded-xl font-bold italic" />
                                @error('reservation_time') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="form-control">
                            <x-input-label value="Special Requests" />
                            <textarea wire:model="notes" class="textarea textarea-bordered h-24 rounded-xl" placeholder="Window seat, anniversary, etc."></textarea>
                        </div>

                        <div class="pt-6">
                            <button type="submit" class="btn btn-primary btn-block btn-lg rounded-2xl font-black italic shadow-xl">
                                REQUEST VERIFICATION CODE →
                            </button>
                        </div>
                    </form>
                @else
                    <form wire:submit.prevent="verifyAndBook" class="space-y-8 animate-in slide-in-from-right-4 duration-300">
                        <div class="text-center bg-base-200 p-8 rounded-3xl border border-base-300">
                            <h3 class="font-black text-xl italic uppercase mb-2">Almost Done!</h3>
                            <p class="text-xs font-bold opacity-50 uppercase tracking-widest leading-relaxed">Enter the 4-digit code sent to <br/><span class="text-primary text-sm">{{ $customer_phone }}</span></p>
                            
                            <div class="mt-8 max-w-xs mx-auto">
                                <input 
                                    type="text" 
                                    wire:model="otp_input" 
                                    placeholder="----" 
                                    class="input input-bordered input-lg w-full text-center text-3xl font-black tracking-[0.5em] rounded-2xl border-2 focus:border-primary" 
                                    maxlength="4" />
                                @error('otp_input') <span class="text-error text-xs mt-2 block font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex gap-4">
                            <button type="button" wire:click="$set('step', 1)" class="btn btn-ghost flex-grow font-black italic opacity-50">← BACK</button>
                            <button type="submit" class="btn btn-primary px-12 rounded-2xl font-black italic shadow-2xl">
                                CONFIRM RESERVATION →
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
