<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="navbar bg-base-100 border-b border-base-300 px-4 sm:px-8 shadow-sm">
    <div class="flex-1">
        <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost text-xl font-bold gap-2">
            <x-application-logo class="w-8 h-8 fill-primary" />
            <span class="hidden sm:inline">AstroRestro</span>
        </a>
    </div>
    
    <div class="flex-none gap-2">
        <!-- Desktop Menu -->
        <div class="hidden sm:flex items-center gap-1">
            <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost btn-sm {{ request()->routeIs('dashboard') ? 'btn-active' : '' }}">
                {{ __('Dashboard') }}
            </a>
            
            @if(auth()->user()->isSuperAdmin())
                <div class="dropdown dropdown-hover dropdown-bottom">
                    <div tabindex="0" role="button" class="btn btn-ghost btn-sm {{ request()->routeIs('admin.*') ? 'btn-active' : '' }}">
                        {{ __('Management') }}
                    </div>
                    <ul tabindex="0" class="dropdown-content z-[1] menu p-2 shadow bg-base-100 rounded-box w-64 border border-base-300">
                        <li><a href="{{ route('admin.reports') }}" wire:navigate class="font-black text-primary">{{ __('Analytics Hub') }}</a></li>
                        <li><a href="{{ route('admin.z-report') }}" wire:navigate class="font-bold text-secondary italic">{{ __('Daily Z-Report') }}</a></li>
                        <li><a href="{{ route('admin.orders') }}" wire:navigate>{{ __('Order History') }}</a></li>
                        <li><a href="{{ route('admin.reservations') }}" wire:navigate>{{ __('Reservations') }}</a></li>
                        <li><a href="{{ route('admin.expenses') }}" wire:navigate>{{ __('Expense Tracker') }}</a></li>
                        <li><a href="{{ route('admin.audit') }}" wire:navigate>{{ __('Audit Logs') }}</a></li>
                        <div class="divider my-0 opacity-50"></div>
                        <li><a href="{{ route('admin.inventory') }}" wire:navigate>{{ __('Inventory / Stock') }}</a></li>
                        <li><a href="{{ route('admin.recipes') }}" wire:navigate>{{ __('Recipes (BOM)') }}</a></li>
                        <div class="divider my-0 opacity-50"></div>
                        <li><a href="{{ route('admin.categories') }}" wire:navigate>{{ __('Categories') }}</a></li>
                        <li><a href="{{ route('admin.products') }}" wire:navigate>{{ __('Products') }}</a></li>
                        <li><a href="{{ route('admin.taxes') }}" wire:navigate>{{ __('Tax Rates') }}</a></li>
                        <li><a href="{{ route('admin.branches') }}" wire:navigate>{{ __('Branches') }}</a></li>
                        <li><a href="{{ route('admin.features') }}" wire:navigate>{{ __('Feature Toggles') }}</a></li>
                    </ul>
                </div>
            @endif
        </div>

        <!-- Profile Dropdown -->
        <div class="dropdown dropdown-end ml-2">
            <div tabindex="0" role="button" class="btn btn-ghost btn-circle avatar placeholder">
                <div class="bg-primary text-primary-content rounded-full w-10">
                    <span class="text-xs">{{ substr(auth()->user()->name, 0, 1) }}</span>
                </div>
            </div>
            <ul tabindex="0" class="mt-3 z-[1] p-2 shadow menu menu-sm dropdown-content bg-base-100 rounded-box w-52 border border-base-300">
                <li><div class="px-4 py-2 font-bold opacity-50">{{ auth()->user()->name }}</div></li>
                <li><a href="{{ route('profile') }}" wire:navigate>{{ __('Profile') }}</a></li>
                <li><button wire:click="logout" class="text-error">{{ __('Log Out') }}</button></li>
            </ul>
        </div>
    </div>
</div>
