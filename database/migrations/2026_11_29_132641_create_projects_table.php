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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('workspace_path')->nullable();
            $table->string('repo_url')->nullable();
            $table->string('target_type', 32)->default('web_only');
            $table->json('stack_config_json')->nullable();
            $table->longText('brief');
            $table->string('status', 32)->default('queued')->index();
            $table->string('current_stage', 64)->nullable();
            $table->unsignedTinyInteger('revision_count')->default(0);
            $table->unsignedTinyInteger('max_revisions')->default(3);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
