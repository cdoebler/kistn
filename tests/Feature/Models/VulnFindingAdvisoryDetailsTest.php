<?php

use App\Models\VulnFinding;
use Illuminate\Support\Str;

test('fills title and CVE on every row of the advisory that lacks them, across packages', function (): void {
    $first = VulnFinding::factory()->create(['advisory_id' => 'PKSA-aaaa-bbbb-cccc']);
    $second = VulnFinding::factory()->create(['advisory_id' => 'PKSA-aaaa-bbbb-cccc']);
    $other = VulnFinding::factory()->create(['advisory_id' => 'PKSA-zzzz-zzzz-zzzz']);

    VulnFinding::fillAdvisoryDetails([
        ['advisory_id' => 'PKSA-aaaa-bbbb-cccc', 'title' => '  Header injection  ', 'cve_id' => 'cve-2026-1234'],
    ]);

    expect($first->fresh()->only('title', 'cve_id'))->toBe(['title' => 'Header injection', 'cve_id' => 'CVE-2026-1234'])
        ->and($second->fresh()->only('title', 'cve_id'))->toBe(['title' => 'Header injection', 'cve_id' => 'CVE-2026-1234'])
        ->and($other->fresh()->only('title', 'cve_id'))->toBe(['title' => null, 'cve_id' => null]);
});

test('client-reported details only fill gaps, never overwrite', function (): void {
    $finding = VulnFinding::factory()->create(['advisory_id' => 'GHSA-aaaa-bbbb-cccc', 'title' => 'Real title', 'cve_id' => null]);

    VulnFinding::fillAdvisoryDetails([
        ['advisory_id' => 'GHSA-aaaa-bbbb-cccc', 'title' => 'Spoofed title', 'cve_id' => 'CVE-2026-9999'],
    ]);

    expect($finding->fresh()->only('title', 'cve_id'))->toBe(['title' => 'Real title', 'cve_id' => 'CVE-2026-9999']);
});

test('authoritative (server audit) details overwrite, but a missing value keeps the stored one', function (): void {
    $finding = VulnFinding::factory()->create(['advisory_id' => 'GHSA-aaaa-bbbb-cccc', 'title' => 'Spoofed title', 'cve_id' => 'CVE-2026-1111']);

    VulnFinding::fillAdvisoryDetails([['advisory_id' => 'GHSA-aaaa-bbbb-cccc', 'title' => 'Real title', 'cve_id' => null]], authoritative: true);

    expect($finding->fresh()->only('title', 'cve_id'))->toBe(['title' => 'Real title', 'cve_id' => 'CVE-2026-1111']);
});

test('a CVE advisory id is its own CVE; malformed CVEs and blank titles are dropped; long titles are truncated', function (): void {
    $wp = VulnFinding::factory()->create(['advisory_id' => 'CVE-2024-28000']);
    $malformed = VulnFinding::factory()->create(['advisory_id' => 'GHSA-mmmm-mmmm-mmmm']);
    $long = VulnFinding::factory()->create(['advisory_id' => 'GHSA-llll-llll-llll']);

    VulnFinding::fillAdvisoryDetails([
        ['advisory_id' => 'CVE-2024-28000'],
        ['advisory_id' => 'GHSA-mmmm-mmmm-mmmm', 'title' => '   ', 'cve_id' => 'not-a-cve'],
        ['advisory_id' => 'GHSA-llll-llll-llll', 'title' => str_repeat('x', 1000)],
    ]);

    expect($wp->fresh()->cve_id)->toBe('CVE-2024-28000')
        ->and($malformed->fresh()->only('title', 'cve_id'))->toBe(['title' => null, 'cve_id' => null])
        ->and(Str::length($long->fresh()->title))->toBeLessThanOrEqual(255);
});
