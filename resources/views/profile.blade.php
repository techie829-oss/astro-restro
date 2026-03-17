<x-app-layout>
    <x-slot name="header">
        {{ __('Profile Settings') }}
    </x-slot>

    <div class="space-y-8 max-w-4xl mx-auto animate-in fade-in duration-500">
        <div class="card bg-base-100 shadow-xl border border-base-300 overflow-hidden">
            <div class="card-body p-0">
                <div class="bg-base-200/50 p-6 border-b border-base-300">
                    <h3 class="text-xl font-black italic uppercase">Profile Information</h3>
                    <p class="text-xs opacity-50 font-bold tracking-widest mt-1">Update your account's profile information and email address.</p>
                </div>
                <div class="p-8">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>
        </div>

        <div class="card bg-base-100 shadow-xl border border-base-300 overflow-hidden">
            <div class="card-body p-0">
                <div class="bg-base-200/50 p-6 border-b border-base-300">
                    <h3 class="text-xl font-black italic uppercase">Security</h3>
                    <p class="text-xs opacity-50 font-bold tracking-widest mt-1">Ensure your account is using a long, random password to stay secure.</p>
                </div>
                <div class="p-8">
                    <livewire:profile.update-password-form />
                </div>
            </div>
        </div>

        <div class="card bg-error/5 shadow-xl border border-error/20 overflow-hidden">
            <div class="card-body p-0">
                <div class="bg-error/10 p-6 border-b border-error/20">
                    <h3 class="text-xl font-black text-error italic uppercase">Danger Zone</h3>
                    <p class="text-xs text-error/60 font-bold tracking-widest mt-1">Once your account is deleted, all of its resources and data will be permanently deleted.</p>
                </div>
                <div class="p-8">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
