<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24)->index();
            $table->string('status', 24)->default('completed')->index();
            $table->longText('content')->nullable();
            $table->json('attachments_json')->nullable();
            $table->json('trace_json')->nullable();
            $table->foreignId('ai_account_id')->nullable()->constrained('ai_accounts')->nullOnDelete();
            $table->string('conversation_id', 120)->nullable();
            $table->string('model_used', 120)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_chat_messages');
    }
};
