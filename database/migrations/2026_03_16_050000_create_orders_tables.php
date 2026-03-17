<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Orders Master Table
        Schema::create('orders', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('branch_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('user_id')->constrained()->onDelete('cascade'); // Who took the order
            $blueprint->foreignId('table_id')->nullable()->constrained()->onDelete('set null');
            
            $blueprint->string('order_number')->unique();
            $blueprint->enum('order_type', ['dine_in', 'takeaway', 'delivery'])->default('dine_in');
            $blueprint->enum('status', ['pending', 'confirmed', 'preparing', 'ready', 'served', 'paid', 'cancelled'])->default('pending');
            
            $blueprint->decimal('total_amount', 12, 2)->default(0);
            $blueprint->decimal('tax_amount', 12, 2)->default(0);
            $blueprint->decimal('discount_amount', 12, 2)->default(0);
            $blueprint->decimal('payable_amount', 12, 2)->default(0);
            
            $blueprint->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $blueprint->string('payment_method')->nullable(); // cash, card, upi
            
            $blueprint->text('notes')->nullable();
            $blueprint->timestamps();
            $blueprint->softDeletes();
        });

        // Order Items (Snapshots)
        Schema::create('order_items', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('order_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('product_id')->nullable()->constrained()->onDelete('set null');
            
            $blueprint->string('product_name'); // Snapshot
            $blueprint->integer('quantity');
            $blueprint->decimal('price', 12, 2); // Snapshot (Price at sale)
            $blueprint->decimal('tax_percentage', 5, 2)->default(0); // Snapshot
            $blueprint->decimal('tax_amount', 12, 2)->default(0); // Snapshot
            $blueprint->decimal('total_amount', 12, 2);
            
            $blueprint->text('notes')->nullable(); // Special instructions for kitchen
            $blueprint->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
