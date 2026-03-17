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
        // 1. Roles
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        Role::firstOrCreate(['name' => 'branch_manager']);
        Role::firstOrCreate(['name' => 'cashier']);

        // 2. Main Branch
        $branch = Branch::firstOrCreate(
            ['slug' => 'main-outlet'],
            [
                'name' => 'Main Outlet',
                'phone' => '9876543210',
                'email' => 'main@astrorestro.test',
                'address' => 'HSR Layout, Bangalore',
                'gst_number' => '29AAAAA0000A1Z5',
                'is_active' => true,
            ]
        );

        // 3. Super Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@astrorestro.test'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'branch_id' => $branch->id,
                'is_active' => true,
            ]
        );
        $admin->assignRole($superAdminRole);

        // 4. Tax Rates
        $gst5 = TaxRate::updateOrCreate(['name' => 'GST 5%'], ['percentage' => 5]);
        $gst18 = TaxRate::updateOrCreate(['name' => 'GST 18%'], ['percentage' => 18]);

        // 5. Floors & Tables
        $groundFloor = Floor::updateOrCreate(
            ['slug' => 'ground-floor', 'branch_id' => $branch->id],
            ['name' => 'Ground Floor', 'is_active' => true]
        );

        for ($i = 1; $i <= 6; $i++) {
            Table::updateOrCreate(
                ['slug' => "t-$i", 'branch_id' => $branch->id],
                [
                    'floor_id' => $groundFloor->id,
                    'name' => "Table $i",
                    'capacity' => ($i % 2 == 0) ? 4 : 2,
                    'status' => 'available'
                ]
            );
        }

        // 6. Categories & Products
        $categories = [
            'Starters' => ['Paneer Tikka', 'Chicken Wings', 'Spring Rolls'],
            'Main Course' => ['Butter Chicken', 'Dal Makhani', 'Veg Biryani'],
            'Drinks' => ['Coke', 'Fresh Lime Soda', 'Cold Coffee'],
        ];

        foreach ($categories as $catName => $products) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($catName)],
                ['name' => $catName, 'is_active' => true]
            );

            foreach ($products as $prodName) {
                Product::updateOrCreate(
                    ['slug' => Str::slug($prodName)],
                    [
                        'category_id' => $category->id,
                        'tax_rate_id' => $gst5->id,
                        'name' => $prodName,
                        'base_price' => rand(100, 500),
                        'is_veg' => ($catName != 'Drinks' && str_contains($prodName, 'Chicken')) ? false : true,
                    ]
                );
            }
        }

        // 7. Features
        $features = [
            ['key' => 'website_mode', 'label' => 'Public Landing Page', 'is_enabled' => true],
            ['key' => 'inventory_tracking', 'label' => 'Inventory Tracking', 'is_enabled' => false],
            ['key' => 'qr_ordering', 'label' => 'QR Table Ordering', 'is_enabled' => false],
        ];

        foreach ($features as $feature) {
            FeatureSetting::updateOrCreate(['key' => $feature['key']], $feature);
        }
    }
}
