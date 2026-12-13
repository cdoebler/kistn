<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_ecosystems', function (Blueprint $table): void {
            $table->json('client_reported_advisories')->nullable()->after('last_audited_at');
        });
    }

    public function down(): void
    {
        Schema::table('project_ecosystems', function (Blueprint $table): void {
            $table->dropColumn('client_reported_advisories');
        });
    }
};
