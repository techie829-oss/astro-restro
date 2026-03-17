<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Tax Rates (e.g., GST 5%, GST 18%)
        Schema::create('tax_rates', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->string('name');
            $blueprint->decimal('percentage', 5, 2);
            $blueprint->boolean('is_active')->default(true);
            $blueprint->timestamps();
        });

        // Menu Categories (Global)
        Schema::create('categories', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->string('name');
            $blueprint->string('slug')->unique();
            $blueprint->string('image')->nullable();
            $blueprint->boolean('is_active')->default(true);
            $blueprint->timestamps();
            $blueprint->softDeletes();
        });

        // Global Products Catalog
        Schema::create('products', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('category_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('tax_rate_id')->nullable()->constrained()->onDelete('set null');
            $blueprint->string('name');
            $blueprint->string('slug')->unique();
            $blueprint->text('description')->nullable();
            $blueprint->string('image')->nullable();
            $blueprint->decimal('base_price', 10, 2); // Default price
            $blueprint->boolean('is_veg')->default(true);
            $blueprint->timestamps();
            $blueprint->softDeletes();
        });

        // Branch-specific product overrides (Pricing & Availability)
        Schema::create('product_branch_settings', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('product_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('branch_id')->constrained()->onDelete('cascade');
            $blueprint->decimal('price', 10, 2)->nullable(); // If null, use base_price
            $blueprint->boolean('is_available')->default(true);
            $blueprint->timestamps();

            $blueprint->unique(['product_id', 'branch_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('product_branch_settings');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('tax_rates');
    }
};
