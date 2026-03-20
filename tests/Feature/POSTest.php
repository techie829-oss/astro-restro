<?php

use App\Models\User;
use App\Models\Branch;
use App\Models\Floor;
use App\Models\Table;
use App\Models\Category;
use App\Models\Product;
use Spatie\Permission\Models\Role;
use Livewire\Volt\Volt;

it('can render the POS component and see items', function () {
    // 1. Roles
    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);

    // 2. Main Branch
    $branch = Branch::create([
        'slug' => 'main-outlet',
        'name' => 'Main Outlet',
        'phone' => '9876543210',
        'email' => 'main@astrorestro.test',
        'address' => 'HSR Layout, Bangalore',
        'gst_number' => '29AAAAA0000A1Z5',
        'is_active' => true,
    ]);

    // 3. Super Admin User
    $user = User::factory()->create([
        'branch_id' => $branch->id,
        'email' => 'admin@astrorestro.test',
        'name' => 'Test Admin'
    ]);
    $user->assignRole($superAdminRole);
    
    // 4. Data
    $cat = Category::create(['name' => 'Test Category', 'slug' => 'test-cat', 'is_active' => true]);
    Product::create([
        'category_id' => $cat->id,
        'name' => 'Test Product',
        'slug' => 'test-product',
        'base_price' => 100,
        'is_active' => true
    ]);
    
    $this->actingAs($user);
    
    $component = Volt::test('pages.pos');
    echo $component->html();
    
    $component->assertStatus(200)
        ->assertSee('Test Product');
});
