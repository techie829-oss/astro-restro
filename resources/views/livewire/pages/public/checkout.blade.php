<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentLog;
use App\Services\FeatureManager;
use App\Services\SMSService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Api;

new #[Layout('layouts.public')] class extends Component {
    public Branch $branch;
    public $cart = [];
    public $total = 0;
    
    // Form Fields
    public $customer_name = '';
    public $customer_phone = '';
    public $order_type = ''; 
    public $address = '';
    public $payment_method = 'counter';
    public $notes = '';

    // OTP Logic
    public $step = 1; // 1: Details, 2: OTP Verification
    public $otp_input = '';
    public $is_verified = false;

    public function mount($slug) {
        $this->branch = Branch::where('slug', $slug)->firstOrFail();
        $this->cart = Session::get('public_cart', []);
        
        if (empty($this->cart)) {
            return redirect()->route('public.menu', ['slug' => $this->branch->slug]);
        }

        $this->calculateTotal();
        
        $featureManager = new FeatureManager();
        if ($featureManager->isEnabled('online_delivery')) {
            $this->order_type = 'delivery';
        } elseif ($featureManager->isEnabled('store_pickup')) {
            $this->order_type = 'pickup';
        }
    }

    private function calculateTotal() {
        $this->total = collect($this->cart)->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    public function sendOtp() {
        $this->validate([
            'customer_name' => 'required|min:3',
            'customer_phone' => 'required|numeric|digits:10',
            'order_type' => 'required',
            'address' => $this->order_type === 'delivery' ? 'required|min:10' : 'nullable',
        ]);

        SMSService::sendOTP($this->customer_phone);
        $this->step = 2;
        $this->dispatch('notify', ['message' => 'OTP sent to your phone!', 'type' => 'info']);
    }

    public function verifyAndPlaceOrder() {
        if (SMSService::verifyOTP($this->customer_phone, $this->otp_input)) {
            $this->is_verified = true;
            
            if ($this->payment_method === 'online') {
                return $this->processOnlinePayment();
            }

            return $this->completeOrder();
        }

        $this->addError('otp_input', 'Invalid OTP. Please try again.');
    }

    private function processOnlinePayment() {
        $api = new Api(config('services.razorpay.key', 'rzp_test_placeholder'), config('services.razorpay.secret', 'secret_placeholder'));
        
        try {
            $amount = ($this->total + ($this->order_type === 'delivery' ? 40 : 0)) * 100;
            
            $razorpayOrder = $api->order->create([
                'receipt'         => 'rcpt_' . time(),
                'amount'          => $amount,
                'currency'        => 'INR',
            ]);

            // Create Order first in "Pending" state
            $order = $this->createOrderInDB([
                'gateway_order_id' => $razorpayOrder['id'],
                'payment_status' => 'unpaid',
                'status' => 'pending'
            ]);

            $this->dispatch('initiateRazorpay', [
                'key' => config('services.razorpay.key', 'rzp_test_placeholder'),
                'amount' => $razorpayOrder['amount'],
                'order_id' => $razorpayOrder['id'],
                'name' => $this->branch->name,
                'customer_name' => $this->customer_name,
                'customer_phone' => $this->customer_phone,
            ]);
        } catch (\Exception $e) {
            Log::error('Razorpay Error: ' . $e->getMessage());
            $this->dispatch('notify', ['message' => 'Payment gateway error.', 'type' => 'error']);
        }
    }

    private function createOrderInDB($extraData = []) {
        $botUser = \App\Models\User::where('email', 'bot@astrorestro.test')->first();
        
        return DB::transaction(function () use ($botUser, $extraData) {
            $order = Order::create(array_merge([
                'branch_id' => $this->branch->id,
                'user_id' => $botUser->id ?? 1, 
                'order_number' => Order::generateOrderNumber(),
                'order_type' => $this->order_type === 'delivery' ? 'delivery' : 'takeaway',
                'status' => 'pending',
                'total_amount' => $this->total,
                'payable_amount' => $this->total + ($this->order_type === 'delivery' ? 40 : 0),
                'payment_method' => $this->payment_method,
                'payment_status' => 'unpaid',
                'notes' => "Verified Customer: {$this->customer_name} | Phone: {$this->customer_phone} | " . $this->notes,
            ], $extraData));

            foreach ($this->cart as $item) {
                $product = \App\Models\Product::find($item['id']);
                $taxRate = $product->getTaxForBranch($this->branch->id);
                $taxPercent = $taxRate->percentage ?? 0;
                $itemPrice = $item['price'];
                $taxAmount = ($itemPrice * $item['quantity']) * ($taxPercent / 100);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'price' => $itemPrice,
                    'tax_percentage' => $taxPercent,
                    'tax_amount' => $taxAmount,
                    'total_amount' => ($itemPrice * $item['quantity']) + $taxAmount,
                ]);
            }

            return $order;
        });
    }

    public function completeOrder($gatewayData = null) {
        if ($gatewayData) {
            // Find the pending order and update it
            $order = Order::where('gateway_order_id', $gatewayData['razorpay_order_id'])->first();
            if ($order) {
                $order->update([
                    'payment_status' => 'paid',
                    'gateway_payment_id' => $gatewayData['razorpay_payment_id'],
                    'status' => 'confirmed'
                ]);

                PaymentLog::create([
                    'order_id' => $order->id,
                    'gateway' => 'razorpay',
                    'event' => 'payment_success_client',
                    'payload' => $gatewayData
                ]);

                Session::forget('public_cart');
                return redirect()->route('public.track', ['order_number' => $order->order_number]);
            }
        } else {
            // Manual Payment / Pay at Store
            $order = $this->createOrderInDB();
            Session::forget('public_cart');
            return redirect()->route('public.track', ['order_number' => $order->order_number]);
        }
    }

    public function with() {
        $featureManager = new FeatureManager();
        return [
            'canDeliver' => $featureManager->isEnabled('online_delivery'),
            'canPickup' => $featureManager->isEnabled('store_pickup'),
        ];
    }
}; ?>

<div class="min-h-screen bg-base-200 py-12 px-4" 
     x-data="{ 
        init() {
            window.addEventListener('initiateRazorpay', event => {
                const options = {
                    'key': event.detail[0].key,
                    'amount': event.detail[0].amount,
                    'currency': 'INR',
                    'name': event.detail[0].name,
                    'description': 'Food Order Payment',
                    'order_id': event.detail[0].order_id,
                    'handler': function (response) {
                        $wire.completeOrder(response);
                    },
                    'prefill': {
                        'name': event.detail[0].customer_name,
                        'contact': event.detail[0].customer_phone
                    },
                    'theme': { 'color': '#FF5200' }
                };
                const rzp = new Razorpay(options);
                rzp.open();
            });
        }
     }">
    
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Order Form -->
        <div class="lg:col-span-7 space-y-6">
            <div class="card bg-base-100 shadow-xl border border-base-300">
                <div class="card-body">
                    <div class="flex justify-between items-center mb-8">
                        <div>
                            <h2 class="text-3xl font-black italic uppercase text-primary">Secure Checkout</h2>
                            <p class="opacity-50 text-[10px] font-black uppercase tracking-widest">{{ $branch->name }}</p>
                        </div>
                        <ul class="steps steps-horizontal">
                            <li class="step step-primary font-black italic text-[10px] uppercase">Details</li>
                            <li class="step {{ $step >= 2 ? 'step-primary' : '' }} font-black italic text-[10px] uppercase">Verify</li>
                        </ul>
                    </div>

                    @if($step == 1)
                        <!-- STEP 1: Details -->
                        <form wire:submit.prevent="sendOtp" class="space-y-6 animate-in fade-in duration-300">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

                            <div class="form-control">
                                <x-input-label value="Order Type" />
                                <div class="flex gap-4">
                                    @if($canDeliver)
                                        <label class="label cursor-pointer flex-grow bg-base-200 p-4 rounded-xl border-2 {{ $order_type == 'delivery' ? 'border-primary shadow-lg' : 'border-transparent' }} transition-all">
                                            <input type="radio" wire:model.live="order_type" value="delivery" class="radio radio-primary" />
                                            <span class="label-text font-black uppercase ml-4 text-xs">🏠 Delivery</span>
                                        </label>
                                    @endif
                                    @if($canPickup)
                                        <label class="label cursor-pointer flex-grow bg-base-200 p-4 rounded-xl border-2 {{ $order_type == 'pickup' ? 'border-primary shadow-lg' : 'border-transparent' }} transition-all">
                                            <input type="radio" wire:model.live="order_type" value="pickup" class="radio radio-primary" />
                                            <span class="label-text font-black uppercase ml-4 text-xs">🥡 Pickup</span>
                                        </label>
                                    @endif
                                </div>
                            </div>

                            @if($order_type == 'delivery')
                                <div class="form-control animate-in slide-in-from-top-2">
                                    <x-input-label value="Delivery Address" />
                                    <textarea wire:model="address" class="textarea textarea-bordered h-24 rounded-xl" placeholder="Full address with landmarks..."></textarea>
                                    @error('address') <span class="text-error text-xs mt-1">{{ $message }}</span> @enderror
                                </div>
                            @endif

                            <div class="form-control">
                                <x-input-label value="Payment Method" />
                                <div class="flex gap-4">
                                    <label class="label cursor-pointer flex-grow bg-base-200 p-4 rounded-xl border-2 {{ $payment_method == 'counter' ? 'border-primary' : 'border-transparent' }}">
                                        <input type="radio" wire:model.live="payment_method" value="counter" class="radio radio-primary" />
                                        <span class="label-text font-black uppercase ml-4 text-xs">🏧 Pay at Store</span>
                                    </label>
                                    <label class="label cursor-pointer flex-grow bg-base-200 p-4 rounded-xl border-2 {{ $payment_method == 'online' ? 'border-primary' : 'border-transparent' }}">
                                        <input type="radio" wire:model.live="payment_method" value="online" class="radio radio-primary" />
                                        <span class="label-text font-black uppercase ml-4 text-xs">💳 Pay Online</span>
                                    </label>
                                </div>
                            </div>

                            <div class="pt-6">
                                <button type="submit" class="btn btn-primary btn-block btn-lg rounded-2xl font-black italic shadow-xl">
                                    CONTINUE TO VERIFY →
                                </button>
                            </div>
                        </form>
                    @else
                        <!-- STEP 2: OTP Verification -->
                        <form wire:submit.prevent="verifyAndPlaceOrder" class="space-y-8 animate-in slide-in-from-right-4 duration-300">
                            <div class="text-center bg-base-200 p-8 rounded-3xl border border-base-300">
                                <h3 class="font-black text-xl italic uppercase mb-2">Verify your phone</h3>
                                <p class="text-xs font-bold opacity-50 uppercase tracking-widest">A 4-digit code was sent to <span class="text-primary">{{ $customer_phone }}</span></p>
                                
                                <div class="mt-8 max-w-xs mx-auto">
                                    <input 
                                        type="text" 
                                        wire:model="otp_input" 
                                        placeholder="Enter 1234" 
                                        class="input input-bordered input-lg w-full text-center text-3xl font-black tracking-[0.5em] rounded-2xl border-2 focus:border-primary" 
                                        maxlength="4" />
                                    @error('otp_input') <span class="text-error text-xs mt-2 block font-bold">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <button type="button" wire:click="$set('step', 1)" class="btn btn-ghost flex-grow font-black italic">← EDIT DETAILS</button>
                                <button type="submit" class="btn btn-primary px-12 rounded-2xl font-black italic shadow-2xl">
                                    {{ $payment_method == 'online' ? 'PAY & PLACE ORDER →' : 'CONFIRM & PLACE ORDER →' }}
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="lg:col-span-5">
            <div class="card bg-base-100 shadow-xl border border-base-300 sticky top-24 overflow-hidden">
                <div class="card-body">
                    <h3 class="font-black text-xl italic uppercase border-b border-base-200 pb-4 mb-4">Basket Summary</h3>
                    
                    <div class="space-y-4 mb-8 max-h-[40vh] overflow-y-auto pr-2">
                        @foreach($cart as $item)
                            <div class="flex justify-between items-center">
                                <div class="flex items-center gap-3">
                                    <div class="badge badge-primary font-black italic">x{{ $item['quantity'] }}</div>
                                    <div class="font-black text-sm leading-tight italic">{{ $item['name'] }}</div>
                                </div>
                                <div class="font-black text-primary">₹ {{ number_format($item['price'] * $item['quantity'], 2) }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="bg-base-200/50 p-6 rounded-3xl space-y-2 border border-base-300">
                        <div class="flex justify-between text-[10px] font-black opacity-40 uppercase tracking-widest">
                            <span>Base Subtotal</span>
                            <span>₹ {{ number_format($total, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-[10px] font-black opacity-40 uppercase tracking-widest">
                            <span>Delivery/Service</span>
                            <span class="text-success">{{ $order_type == 'delivery' ? '₹ 40.00' : 'FREE' }}</span>
                        </div>
                        <div class="divider opacity-10"></div>
                        <div class="flex justify-between text-3xl font-black text-primary italic tracking-tighter">
                            <span>TOTAL</span>
                            <span>₹ {{ number_format($total + ($order_type == 'delivery' ? 40 : 0), 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
