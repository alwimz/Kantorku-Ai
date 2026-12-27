<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('ai_accounts', 'image_cooldown_until')) {
                $table->timestamp('image_cooldown_until')->nullable()->after('cooldown_until');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_accounts', function (Blueprint $table): void {
            if (Schema::hasColumn('ai_accounts', 'image_cooldown_until')) {
                $table->dropColumn('image_cooldown_until');
            }
        });
    }
};
