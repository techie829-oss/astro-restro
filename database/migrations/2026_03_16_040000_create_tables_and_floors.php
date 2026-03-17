<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Floors / Zones (e.g., Ground Floor, Rooftop, AC Hall)
        Schema::create('floors', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('branch_id')->constrained()->onDelete('cascade');
            $blueprint->string('name');
            $blueprint->string('slug');
            $blueprint->boolean('is_active')->default(true);
            $blueprint->timestamps();
            $blueprint->softDeletes();

            $blueprint->unique(['branch_id', 'slug']);
        });

        // Restaurant Tables
        Schema::create('tables', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->foreignId('branch_id')->constrained()->onDelete('cascade');
            $blueprint->foreignId('floor_id')->constrained()->onDelete('cascade');
            $blueprint->string('name');
            $blueprint->string('slug');
            $blueprint->integer('capacity')->default(2);
            $blueprint->string('status')->default('available'); // available, occupied, billed, reserved
            $blueprint->boolean('is_active')->default(true);
            $blueprint->timestamps();
            $blueprint->softDeletes();

            $blueprint->unique(['branch_id', 'slug']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('tables');
        Schema::dropIfExists('floors');
    }
};
