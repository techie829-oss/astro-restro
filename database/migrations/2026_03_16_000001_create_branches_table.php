<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('branches', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->string('name');
            $blueprint->string('slug')->unique();
            $blueprint->string('phone')->nullable();
            $blueprint->string('email')->nullable();
            $blueprint->text('address')->nullable();
            $blueprint->string('gst_number')->nullable();
            $blueprint->boolean('is_active')->default(true);
            $blueprint->json('settings')->nullable();
            $blueprint->timestamps();
            $blueprint->softDeletes();
        });
    }

    public function down(): void {
        Schema::dropIfExists('branches');
    }
};
