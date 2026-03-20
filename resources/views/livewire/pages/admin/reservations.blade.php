<?php

use Livewire\Volt\Component;
use App\Models\Reservation;
use App\Models\Table;

new class extends Component {
    public function updateStatus($id, $status) {
        $reservation = Reservation::find($id);
        $reservation->update(['status' => $status]);
        $this->dispatch('notify', ['message' => 'Reservation ' . $status, 'type' => 'info']);
    }

    public function with() {
        return [
            'reservations' => Reservation::with('table')->latest()->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-3xl font-black text-primary italic uppercase tracking-tighter">Reservations</h2>
        <div class="badge badge-lg badge-outline font-bold italic">LIVE QUEUE</div>
    </div>

    <div class="grid grid-cols-1 gap-4">
        @forelse($reservations as $res)
            <div class="card bg-base-100 shadow-xl border border-base-300 {{ $res->status == 'pending' ? 'border-l-8 border-l-warning' : '' }}">
                <div class="card-body flex-row justify-between items-center p-6">
                    <div class="flex gap-8 items-center">
                        <div class="text-center bg-base-200 p-4 rounded-2xl min-w-[100px]">
                            <div class="text-xs font-black uppercase opacity-40">{{ $res->reservation_time->format('M d') }}</div>
                            <div class="text-2xl font-black italic">{{ $res->reservation_time->format('H:i') }}</div>
                        </div>
                        
                        <div>
                            <h3 class="text-xl font-black italic uppercase">{{ $res->customer_name }}</h3>
                            <div class="flex gap-4 mt-1">
                                <span class="text-xs font-bold opacity-50 uppercase tracking-widest">📞 {{ $res->customer_phone }}</span>
                                <span class="text-xs font-bold opacity-50 uppercase tracking-widest">👥 {{ $res->guests }} GUESTS</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="badge badge-lg font-black italic uppercase {{ $res->status == 'confirmed' ? 'badge-success' : ($res->status == 'pending' ? 'badge-warning' : 'badge-ghost') }}">
                            {{ $res->status }}
                        </div>
                        
                        <div class="flex gap-2">
                            @if($res->status == 'pending')
                                <button wire:click="updateStatus({{ $res->id }}, 'confirmed')" class="btn btn-success btn-sm rounded-xl font-black italic">CONFIRM</button>
                            @endif
                            @if($res->status != 'cancelled' && $res->status != 'completed')
                                <button wire:click="updateStatus({{ $res->id }}, 'cancelled')" class="btn btn-ghost btn-sm text-error font-bold italic">CANCEL</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-20 opacity-30 italic font-black text-2xl">No reservations found.</div>
        @endforelse
    </div>
</div>
