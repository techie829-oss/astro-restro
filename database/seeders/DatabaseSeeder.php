<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use App\Models\FeatureSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxRate;
use App\Models\Floor;
use App\Models\Table;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ... (Keep existing branch/user/roles logic)
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $branch = Branch::firstOrCreate(['slug' => 'main-outlet'], [
            'name' => 'Main Outlet',
            'phone' => '9876543210',
            'email' => 'main@astrorestro.test',
            'address' => 'HSR Layout, Bangalore',
            'is_active' => true,
        ]);

        $admin = User::firstOrCreate(['email' => 'admin@astrorestro.test'], [
            'name' => 'Super Admin',
            'password' => bcrypt('password'),
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
        $admin->assignRole($superAdminRole);

        // --- NEW MODULAR FEATURE TOGGLES ---
        $features = [
            // Public Presence
            ['key' => 'website_mode', 'label' => 'Public Landing Page', 'is_enabled' => true, 'description' => 'Enables the customer-facing website and outlet discovery.'],
            
            // In-Store Operations
            ['key' => 'dine_in_tables', 'label' => 'Dine-in (Table Based)', 'is_enabled' => true, 'description' => 'Enable table management and server-side ordering.'],
            ['key' => 'token_system', 'label' => 'Token Based (QSR)', 'is_enabled' => false, 'description' => 'Generate order tokens for counter-based pickup.'],
            ['key' => 'pre_dine_in_booking', 'label' => 'Pre-Dine-in Booking', 'is_enabled' => false, 'description' => 'Allow customers to book tables in advance from the website.'],
            
            // E-com & Delivery
            ['key' => 'online_delivery', 'label' => 'Online Home Delivery', 'is_enabled' => false, 'description' => 'Enables address input and delivery fee calculation at checkout.'],
            ['key' => 'store_pickup', 'label' => 'Packed Pickup (Takeaway)', 'is_enabled' => true, 'description' => 'Allow customers to order online and pick up from the store.'],
            
            // Internal Logic
            ['key' => 'inventory_tracking', 'label' => 'Inventory Tracking', 'is_enabled' => true, 'description' => 'Auto-deduct raw materials based on recipes.'],
        ];

        foreach ($features as $feature) {
            FeatureSetting::updateOrCreate(['key' => $feature['key']], $feature);
        }

        // ... (Keep existing categories/products/taxes)
        $this->seedCatalog($branch->id);
    }

    private function seedCatalog($branchId) {
        $gst5 = TaxRate::updateOrCreate(['name' => 'GST 5%'], ['percentage' => 5]);
        $groundFloor = Floor::updateOrCreate(['slug' => 'ground-floor', 'branch_id' => $branchId], ['name' => 'Ground Floor']);
        
        for ($i = 1; $i <= 4; $i++) {
            Table::updateOrCreate(['slug' => "t-$i", 'branch_id' => $branchId], ['floor_id' => $groundFloor->id, 'name' => "Table $i", 'capacity' => 4, 'status' => 'available']);
        }

        $categories = ['Main Course' => ['Butter Chicken', 'Veg Biryani'], 'Drinks' => ['Coke', 'Cold Coffee']];
        foreach ($categories as $catName => $products) {
            $category = Category::updateOrCreate(['slug' => Str::slug($catName)], ['name' => $catName]);
            foreach ($products as $prodName) {
                Product::updateOrCreate(['slug' => Str::slug($prodName)], ['category_id' => $category->id, 'tax_rate_id' => $gst5->id, 'name' => $prodName, 'base_price' => rand(150, 400)]);
            }
        }
    }
}
