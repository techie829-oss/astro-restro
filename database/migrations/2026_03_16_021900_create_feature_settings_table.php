<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('feature_settings', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->string('key')->unique();
            $blueprint->string('label');
            $blueprint->boolean('is_enabled')->default(false);
            $blueprint->text('description')->nullable();
            $blueprint->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('feature_settings');
    }
};
