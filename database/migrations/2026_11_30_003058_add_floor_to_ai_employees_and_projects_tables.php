<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_employees', function (Blueprint $table): void {
            $table->unsignedTinyInteger('floor')->default(1)->after('is_active');
            $table->index(['floor', 'sort_order']);
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->unsignedTinyInteger('floor')->default(1)->after('slug');
            $table->index(['floor', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_employees', function (Blueprint $table): void {
            $table->dropIndex(['floor', 'sort_order']);
            $table->dropColumn('floor');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex(['floor', 'created_at']);
            $table->dropColumn('floor');
        });
    }
};
