<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Advisory title and CVE id. Titles aren't stored anywhere locally, so existing rows get
 * them on their next audit/push (VulnFinding::fillAdvisoryDetails). The CVE id is
 * backfillable only where the advisory id already is one (WordPress findings).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vuln_findings', function (Blueprint $table): void {
            $table->string('title')->nullable()->after('advisory_id');
            $table->string('cve_id', 32)->nullable()->after('title');
        });

        DB::table('vuln_findings')
            ->where('advisory_id', 'like', 'CVE-%')
            ->whereRaw('length(advisory_id) <= 32')
            ->update(['cve_id' => DB::raw('advisory_id')]);
    }

    public function down(): void
    {
        Schema::table('vuln_findings', function (Blueprint $table): void {
            $table->dropColumn(['title', 'cve_id']);
        });
    }
};
