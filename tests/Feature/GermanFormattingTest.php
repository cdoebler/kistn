<?php

use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;

beforeEach(function (): void {
    App::setLocale('de');
});

test('dates use German abbreviations with a period', function (): void {
    expect(CarbonImmutable::create(2026, 12, 10, 14, 5)->translatedFormat(__('d M Y, H:i')))->toBe('10. Dez. 2026, 14:05')
        ->and(CarbonImmutable::create(2026, 3, 1)->translatedFormat(__('d M Y')))->toBe('1. März 2026')
        ->and(CarbonImmutable::create(2026, 5, 9)->translatedFormat(__('d M Y')))->toBe('9. Mai 2026');
});

test('english dates keep their format', function (): void {
    App::setLocale('en');

    expect(CarbonImmutable::create(2026, 12, 10, 14, 5)->translatedFormat(__('d M Y, H:i')))->toBe('10 Dec 2026, 14:05');
});

test('pagination summary is German', function (): void {
    $html = Blade::render('<flux:pagination :paginator="$paginator" />', [
        'paginator' => new LengthAwarePaginator([1, 2, 3, 4], 4, 10),
    ]);

    expect(preg_replace('/\s+/', ' ', strip_tags($html)))->toContain('Zeige 1 bis 4 von 4 Ergebnissen');
});

test('vulnerability badge and attribution read naturally', function (): void {
    expect(trans_choice(':count vuln|:count vulns', 9, ['count' => 9]))->toBe('9 Lücken')
        ->and(trans_choice(':count vuln|:count vulns', 1, ['count' => 1]))->toBe('1 Lücke')
        ->and(__('via :project', ['project' => 'Harbor Booking API']))->toBe('via Harbor Booking API');
});
