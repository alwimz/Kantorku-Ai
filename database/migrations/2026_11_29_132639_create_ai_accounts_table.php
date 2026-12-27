<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email_label')->nullable();
            $table->string('home_dir')->unique();
            $table->unsignedTinyInteger('priority')->default(1)->index();
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('cooldown_until')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->unsignedInteger('total_runs')->default(0);
            $table->unsignedBigInteger('total_tokens_used')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_accounts');
    }
};
