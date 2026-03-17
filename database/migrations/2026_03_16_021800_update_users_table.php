<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $blueprint) {
            $blueprint->unsignedBigInteger('branch_id')->nullable()->after('id')->index();
            $blueprint->string('phone')->nullable()->after('password');
            $blueprint->boolean('is_active')->default(true)->after('phone');
            $blueprint->softDeletes()->after('updated_at');

            $blueprint->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }

    public function down(): void {
        Schema::table('users', function (Blueprint $blueprint) {
            $blueprint->dropForeign(['branch_id']);
            $blueprint->dropColumn(['branch_id', 'phone', 'is_active', 'deleted_at']);
        });
    }
};
