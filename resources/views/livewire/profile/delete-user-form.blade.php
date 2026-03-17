<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="space-y-6">
    <div class="bg-error/10 p-4 rounded-xl border border-error/20 flex gap-4 items-start">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-error shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 17c-.77 1.333.192 3 1.732 3z" /></svg>
        <p class="text-sm text-error/80 font-medium">
            Warning: This action is destructive and irreversible. All your data including branch associations will be erased immediately.
        </p>
    </div>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-xl italic font-black uppercase"
    >{{ __('Terminate Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="p-6 bg-base-100">
            <h2 class="text-lg font-black text-error italic uppercase">
                {{ __('Final Confirmation Required') }}
            </h2>

            <p class="mt-1 text-sm opacity-60 font-bold uppercase tracking-tighter">
                {{ __('Please enter your security password to confirm you want to permanently terminate this account.') }}
            </p>

            <div class="mt-6 form-control">
                <x-input-label for="password" value="{{ __('Security Password') }}" class="sr-only" />

                <x-text-input
                    wire:model="password"
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Verification Password') }}"
                />

                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-2 border-t border-base-300 pt-6">
                <x-secondary-button x-on:click="$dispatch('close')" class="rounded-xl">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="px-8 rounded-xl font-black italic">
                    {{ __('Permanently Delete') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
