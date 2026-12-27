<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_runs', function (Blueprint $table): void {
            $table->dropForeign(['ai_account_id']);
            $table->foreignId('ai_account_id')->nullable()->change();
            $table->foreign('ai_account_id')->references('id')->on('ai_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_runs', function (Blueprint $table): void {
            $table->dropForeign(['ai_account_id']);
            $table->foreignId('ai_account_id')->nullable(false)->change();
            $table->foreign('ai_account_id')->references('id')->on('ai_accounts')->restrictOnDelete();
        });
    }
};
