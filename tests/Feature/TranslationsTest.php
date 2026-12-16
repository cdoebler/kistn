<?php

use Illuminate\Support\Arr;
use Symfony\Component\Finder\Finder;

/**
 * Literal translation keys used in app code, views and routes, mapped to the first file using each.
 * Calls with a variable or an interpolated string can't be resolved statically and are skipped.
 *
 * @return array<string, string>
 */
function translationKeysUsedInSource(): array
{
    $pattern = '/(?:\b__|\btrans_choice|\btrans|@lang)\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\$]|\\\\.)*)")/';
    $keys = [];

    foreach (Finder::create()->files()->name('*.php')->in([app_path(), resource_path('views'), base_path('routes')]) as $file) {
        preg_match_all($pattern, $file->getContents(), $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $key = isset($match[2]) ? stripcslashes($match[2]) : str_replace(['\\\'', '\\\\'], ['\'', '\\'], $match[1]);

            if (! isTranslationFileKey($key)) {
                $keys[$key] ??= $file->getRelativePathname();
            }
        }
    }

    return $keys;
}

/**
 * `trans('carbon')` / `__('auth.failed')` address lang/{locale}/*.php files, not lang/de.json.
 */
function isTranslationFileKey(string $key): bool
{
    return preg_match('/^([a-z_]+)(\.\S+)?$/', $key, $group) === 1
        && (is_file(lang_path("en/{$group[1]}.php")) || is_file(lang_path("de/{$group[1]}.php")));
}

/**
 * @return array<string, string>
 */
function germanJsonTranslations(): array
{
    return json_decode((string) file_get_contents(lang_path('de.json')), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return list<string>
 */
function translationPlaceholders(string $text): array
{
    preg_match_all('/:[a-zA-Z_]+/', $text, $matches);
    $placeholders = array_unique($matches[0]);
    sort($placeholders);

    return $placeholders;
}

test('every literal translation key has a German translation', function (): void {
    $missing = array_diff_key(translationKeysUsedInSource(), germanJsonTranslations());

    expect($missing)->toBe([]);
});

test('every German translation is used in the app', function (): void {
    // Flux's pagination summary looks these up from vendor views.
    $usedByVendor = ['Showing', 'to', 'of', 'results'];

    $unused = array_diff(array_keys(germanJsonTranslations()), array_keys(translationKeysUsedInSource()), $usedByVendor);

    expect(array_values($unused))->toBe([]);
});

test('German translations keep every placeholder of the English key', function (): void {
    $mismatches = [];

    foreach (germanJsonTranslations() as $english => $german) {
        if (translationPlaceholders($english) !== translationPlaceholders($german)) {
            $mismatches[$english] = $german;
        }
    }

    expect($mismatches)->toBe([]);
});

test('German plural translations have as many forms as the English key', function (): void {
    $mismatches = [];

    foreach (germanJsonTranslations() as $english => $german) {
        if (substr_count($english, '|') !== substr_count($german, '|')) {
            $mismatches[$english] = $german;
        }
    }

    expect($mismatches)->toBe([]);
});

test('German translations differ from English unless the term is the same in German', function (): void {
    // Product names, technical terms and loanwords German uses unchanged.
    $sameInGerman = [
        'Audit', 'Child', 'child', 'Client', 'Dashboard', 'dev', 'GitHub', 'Name', 'npm audit', 'OSV',
        'Passkeys', 'Repository', 'System', 'Tokens', 'Updates — :project', 'Version', 'via :project', 'WPScan',
    ];

    $untranslated = array_diff(
        array_keys(array_filter(germanJsonTranslations(), fn (string $german, string $english): bool => $german === $english, ARRAY_FILTER_USE_BOTH)),
        $sameInGerman,
    );

    expect(array_values($untranslated))->toBe([]);
});

test('German translation files define every key of their English counterpart', function (string $file): void {
    $leafKeys = fn (array $lines): array => array_keys(array_filter(Arr::dot($lines), fn (mixed $line): bool => ! is_array($line)));

    $english = $leafKeys(require lang_path("en/{$file}.php"));
    $german = $leafKeys(require lang_path("de/{$file}.php"));

    expect(array_values(array_diff($english, $german)))->toBe([]);
})->with(['auth', 'pagination', 'passwords', 'validation']);
