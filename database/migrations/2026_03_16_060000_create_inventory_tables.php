<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Raw Materials / Stock Items
        Schema::create('inventory_items', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('branch_id')->constrained()->onDelete('cascade');
            $blueprint->string('name');
            $blueprint->string('unit'); // kg, ltr, pcs, gms, ml
            $blueprint->decimal('current_stock', 12, 3)->default(0);
            $blueprint->decimal('low_stock_threshold', 12, 3)->default(0);
            $blueprint->timestamps();
            $blueprint->softDeletes();
        });

        // Recipe mapping (Product -> Raw Materials)
        Schema::create('recipes', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('product_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('inventory_item_id')->constrained()->onDelete('cascade');
            $blueprint->decimal('quantity_required', 12, 3);
            $blueprint->timestamps();
        });

        // Inventory Logs (Audit Trail)
        Schema::create('inventory_transactions', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('branch_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('inventory_item_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('user_id')->constrained()->onDelete('cascade');
            
            $blueprint->enum('type', ['in', 'out', 'wastage', 'sale', 'transfer']);
            $blueprint->decimal('quantity', 12, 3);
            $blueprint->string('reason')->nullable();
            $blueprint->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('inventory_items');
    }
};
