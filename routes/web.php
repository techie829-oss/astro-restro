<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use App\Services\FeatureManager;

// Public Routes
Route::get('/', function () {
    $featureManager = new FeatureManager();
    if (!$featureManager->isEnabled('website_mode')) {
        return redirect()->route('login');
    }
    return view('welcome');
})->name('public.landing');

Volt::route('menu/{slug}', 'pages.public.menu')->name('public.menu');
Volt::route('checkout/{slug}', 'pages.public.checkout')->name('public.checkout');
Volt::route('track/{order_number}', 'pages.public.track')->name('public.track');
Volt::route('book-table', 'pages.public.book-table')->name('public.book');

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Volt::route('dashboard', 'pages.dashboard')->name('dashboard');
    Route::view('profile', 'profile')->name('profile');
    Volt::route('pos', 'pages.pos')->name('pos');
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
        Volt::route('z-report', 'pages.admin.z-report')->name('z-report');
        Volt::route('inventory', 'pages.admin.inventory')->name('inventory');
        Volt::route('recipes', 'pages.admin.recipes')->name('recipes');
        Volt::route('reservations', 'pages.admin.reservations')->name('reservations');
        Volt::route('expenses', 'pages.admin.expenses')->name('expenses');
        Volt::route('audit', 'pages.admin.audit')->name('audit');
    });
});

Route::post('webhooks/razorpay', [App\Http\Controllers\RazorpayWebhookController::class, 'handle'])->name('webhooks.razorpay');

require __DIR__.'/auth.php';
