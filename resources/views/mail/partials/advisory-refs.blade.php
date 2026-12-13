{{-- Compact "Title · CVE-… · source id" line. The CVE is skipped when it is the advisory id itself (WordPress findings). --}}
@php
    $cveId = $finding['cve_id'] ?? null;
    $cveUrl = $cveId !== null && $cveId !== $finding['advisory_id'] ? (new \App\ValueObjects\AdvisoryIdValueObject($cveId))->url() : null;
@endphp
@if (($finding['title'] ?? null) !== null)
    <span style="color:#374151;">{{ $finding['title'] }}</span>
    <span style="color:#9ca3af;"> · </span>
@endif
@if ($cveUrl !== null)
    <a href="{{ $cveUrl }}" style="color:#6b7280; text-decoration:none; white-space:nowrap;">{{ $cveId }}</a>
    <span style="color:#9ca3af;"> · </span>
@endif
@if ($finding['advisory_url'] !== null)
    <a href="{{ $finding['advisory_url'] }}" style="color:#6b7280; text-decoration:none; white-space:nowrap;">{{ $finding['advisory_id'] }}</a>
@else
    <span style="color:#6b7280; white-space:nowrap;">{{ $finding['advisory_id'] }}</span>
@endif
