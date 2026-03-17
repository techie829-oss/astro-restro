<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use App\Services\FeatureManager;

// Public Landing Page (Branch Discovery)
Route::get('/', function () {
    $featureManager = new FeatureManager();
    if (!$featureManager->isEnabled('website_mode')) {
        return redirect()->route('login');
    }
    return view('welcome');
})->name('public.landing');

// Public Dynamic Menu (Outlet specific)
Volt::route('menu/{branch}', 'pages.public.menu')->name('public.menu');

Route::middleware([
    'auth',
    'verified',
])->group(function () {
    // Dashboard (Converted to Volt)
    Volt::route('dashboard', 'pages.dashboard')->name('dashboard');
    
    Route::view('profile', 'profile')->name('profile');
    
    // POS Terminal
    Volt::route('pos', 'pages.pos')->name('pos');

    // Kitchen Display System
    Volt::route('kds', 'pages.kds')->name('kds');

    // Admin Management
    Route::prefix('admin')->name('admin.')->group(function () {
        Volt::route('categories', 'pages.admin.categories')->name('categories');
        Volt::route('products', 'pages.admin.products')->name('products');
        Volt::route('taxes', 'pages.admin.taxes')->name('taxes');
        Volt::route('branches', 'pages.admin.branches')->name('branches');
        Volt::route('features', 'pages.admin.features')->name('features');
        Volt::route('orders', 'pages.admin.orders')->name('orders');
        Volt::route('reports', 'pages.admin.reports')->name('reports');
        Volt::route('inventory', 'pages.admin.inventory')->name('inventory');
        Volt::route('recipes', 'pages.admin.recipes')->name('recipes');
    });
});

require __DIR__.'/auth.php';
