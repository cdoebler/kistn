<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The project whose push or server-side audit inserted the finding first. Not
 * derivable from existing data (findings carry no project, inventory_events don't
 * record audits), so rows predating this column stay NULL — no backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vuln_findings', function (Blueprint $table): void {
            $table->foreignId('reported_by_project_id')->nullable()->after('package_id')
                ->constrained('projects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vuln_findings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reported_by_project_id');
        });
    }
};
