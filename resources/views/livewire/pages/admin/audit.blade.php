<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\AuditLog;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';

    public function with() {
        $query = AuditLog::with(['user', 'branch'])->latest();

        if ($this->search) {
            $query->where('action', 'like', '%' . $this->search . '%')
                  ->orWhere('entity_type', 'like', '%' . $this->search . '%');
        }

        return [
            'logs' => $query->paginate(20),
        ];
    }
}; ?>

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <h2 class="text-3xl font-black text-primary italic uppercase tracking-tighter">Security Audit Logs</h2>
        <div class="flex gap-2">
            <input type="text" placeholder="Search logs..." class="input input-bordered input-sm rounded-lg" wire:model.live="search" />
        </div>
    </div>

    <!-- Audit Logs Table -->
    <div class="card bg-base-100 shadow-2xl border border-base-300 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-zebra table-sm">
                <thead>
                    <tr class="bg-base-200 uppercase text-[10px] tracking-widest opacity-50">
                        <th>Timestamp</th>
                        <th>Staff</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details (Old -> New)</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-[10px] font-bold">{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                            <td>
                                <div class="font-bold text-xs">{{ $log->user->name ?? 'System' }}</div>
                                <div class="text-[10px] opacity-50 uppercase">{{ $log->branch->name ?? 'Global' }}</div>
                            </td>
                            <td>
                                <div class="badge badge-outline badge-xs font-black uppercase tracking-tighter">{{ $log->action }}</div>
                            </td>
                            <td class="text-xs italic opacity-70">
                                {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                            </td>
                            <td>
                                <div class="flex flex-col gap-1 max-w-xs">
                                    @if($log->old_values)
                                        <div class="text-[10px] bg-error/5 text-error p-1 rounded">
                                            OLD: {{ json_encode($log->old_values) }}
                                        </div>
                                    @endif
                                    @if($log->new_values)
                                        <div class="text-[10px] bg-success/5 text-success p-1 rounded">
                                            NEW: {{ json_encode($log->new_values) }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="text-[10px] font-mono opacity-50">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-20 opacity-30 italic font-black">No security logs recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-base-300">
            {{ $logs->links() }}
        </div>
    </div>
</div>
