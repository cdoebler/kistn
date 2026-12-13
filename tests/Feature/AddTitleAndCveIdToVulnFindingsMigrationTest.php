<?php

use App\Models\VulnFinding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

test('migration backfills cve_id where the advisory id is a CVE, leaves the rest for the next audit', function (): void {
    $migration = require database_path('migrations/2026_12_13_103245_add_title_and_cve_id_to_vuln_findings_table.php');
    $migration->down();

    $insert = fn (string $advisoryId): int => DB::table('vuln_findings')->insertGetId(
        [...VulnFinding::factory()->raw(['advisory_id' => $advisoryId]), 'uuid' => (string) Str::uuid()],
    );
    $wordpress = $insert('CVE-2024-28000');
    $composer = $insert('PKSA-aaaa-bbbb-cccc');

    $migration->up();

    expect(VulnFinding::find($wordpress)?->only('title', 'cve_id'))->toBe(['title' => null, 'cve_id' => 'CVE-2024-28000'])
        ->and(VulnFinding::find($composer)?->only('title', 'cve_id'))->toBe(['title' => null, 'cve_id' => null]);
});
