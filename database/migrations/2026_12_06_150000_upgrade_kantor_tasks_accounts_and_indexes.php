<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_tasks', function (Blueprint $table): void {
            if (! Schema::hasColumn('project_tasks', 'current_file')) {
                $table->string('current_file', 255)->nullable()->after('output_summary');
            }
            if (! Schema::hasColumn('project_tasks', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('iteration');
            }
            if (! Schema::hasColumn('project_tasks', 'finished_at')) {
                $table->timestamp('finished_at')->nullable()->after('started_at');
            }
            $table->index(['project_id', 'status', 'stage'], 'idx_project_tasks_proj_status_stage');
        });

        Schema::table('ai_accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('ai_accounts', 'active_runs')) {
                $table->unsignedInteger('active_runs')->default(0)->after('priority');
            }
            if (! Schema::hasColumn('ai_accounts', 'last_used_at')) {
                $table->timestamp('last_used_at')->nullable()->after('image_cooldown_until');
            }
            $table->index(['status', 'active_runs', 'priority'], 'idx_ai_accounts_pool_order');
        });

        Schema::table('task_logs', function (Blueprint $table): void {
            $table->index(['project_id', 'id'], 'idx_task_logs_project_id_seq');
        });

        Schema::table('audit_findings', function (Blueprint $table): void {
            $table->index(['project_id', 'status'], 'idx_audit_findings_project_status');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->index(['floor', 'status', 'updated_at'], 'idx_projects_floor_status_updated');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex('idx_projects_floor_status_updated');
        });

        Schema::table('audit_findings', function (Blueprint $table): void {
            $table->dropIndex('idx_audit_findings_project_status');
        });

        Schema::table('task_logs', function (Blueprint $table): void {
            $table->dropIndex('idx_task_logs_project_id_seq');
        });

        Schema::table('ai_accounts', function (Blueprint $table): void {
            $table->dropIndex('idx_ai_accounts_pool_order');
            $table->dropColumn(['active_runs', 'last_used_at']);
        });

        Schema::table('project_tasks', function (Blueprint $table): void {
            $table->dropIndex('idx_project_tasks_proj_status_stage');
            $table->dropColumn(['current_file', 'started_at', 'finished_at']);
        });
    }
};
