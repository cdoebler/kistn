<?php

namespace App\Models;

use App\Enums\EcosystemEnum;
use App\Enums\SeverityEnum;
use App\Enums\VulnSourceEnum;
use App\ValueObjects\AdvisoryIdValueObject;
use Database\Factories\VulnFindingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * @property SeverityEnum $severity
 * @property VulnSourceEnum $source
 * @property EcosystemEnum $ecosystem proxied from package relation
 * @property string $package_name proxied from package relation
 * @property string|null $title advisory title/summary, null until an audit or push reports it
 * @property string|null $cve_id null when the advisory has no CVE (or none reported yet)
 */
#[Fillable([
    'package_id',
    'reported_by_project_id',
    'package_version',
    'advisory_id',
    'title',
    'cve_id',
    'severity',
    'source',
    'first_seen_at',
    'last_seen_at',
])]
#[WithoutTimestamps]
#[RouteKey('uuid')]
class VulnFinding extends Model
{
    /** @use HasFactory<VulnFindingFactory> */
    use HasFactory, HasUuids;

    /** @return array<int, string> */
    #[\Override]
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /** @return array<string, string> */
    #[\Override]
    protected function casts(): array
    {
        return [
            'severity' => SeverityEnum::class,
            'source' => VulnSourceEnum::class,
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * Title and CVE are facts about the advisory, not about one finding row: store them on
     * every row of the same advisory id (any package, any source, any project).
     *
     * Client-pushed details are free text from one tenant landing in other tenants' rows, so
     * they only fill gaps; server-side audits ($authoritative) overwrite, which also replaces
     * whatever a client put there first.
     *
     * @param  array<int, array{advisory_id: string, title?: string|null, cve_id?: string|null}>  $findings
     */
    public static function fillAdvisoryDetails(array $findings, bool $authoritative = false): void
    {
        $details = [];

        foreach ($findings as $finding) {
            $title = trim($finding['title'] ?? '');
            $cveId = (new AdvisoryIdValueObject($finding['cve_id'] ?? ''))->cveId()
                ?? (new AdvisoryIdValueObject($finding['advisory_id']))->cveId();

            if ($title !== '' || $cveId !== null) {
                $details[$finding['advisory_id']] = [
                    'title' => $title !== '' ? Str::limit($title, 250) : null,
                    'cve_id' => $cveId,
                ];
            }
        }

        if ($details === []) {
            return;
        }

        // ponytail: re-reads matching rows on every run; save() only writes changed ones. Add a "details checked" flag if this read ever shows up in profiling.
        $rows = self::query()
            ->whereIn('advisory_id', array_keys($details))
            ->unless($authoritative, fn ($q) => $q->where(fn ($q) => $q->whereNull('title')->orWhereNull('cve_id')))
            ->get(['id', 'advisory_id', 'title', 'cve_id']);

        foreach ($rows as $row) {
            $reported = $details[$row->advisory_id];
            $row->title = $authoritative ? ($reported['title'] ?? $row->title) : ($row->title ?? $reported['title']);
            $row->cve_id = $authoritative ? ($reported['cve_id'] ?? $row->cve_id) : ($row->cve_id ?? $reported['cve_id']);
            $row->save();
        }

        Log::debug('VulnFinding: advisory details filled', [ // @pest-mutate-ignore logging not asserted in this test suite
            'advisories' => count($details),
            'rows_checked' => $rows->count(),
            'authoritative' => $authoritative,
        ]);
    }

    /**
     * The array shape findings travel in through notification payloads and digest items.
     *
     * @return array{package_name: string, package_version: string, advisory_id: string, severity: string, title: string|null, cve_id: string|null}
     */
    public function toNotificationArray(): array
    {
        return [
            'package_name' => $this->package_name,
            'package_version' => $this->package_version,
            'advisory_id' => $this->advisory_id,
            'severity' => $this->severity->value,
            'title' => $this->title,
            'cve_id' => $this->cve_id,
        ];
    }

    /** @return BelongsTo<Package, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * The project whose push or server-side audit inserted this finding first. NULL
     * for findings older than the column. Shared across users like the finding itself
     * — check ownership before showing its name.
     *
     * @return BelongsTo<Project, $this>
     */
    public function reportedByProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'reported_by_project_id');
    }

    /** @return Attribute<EcosystemEnum, never> */
    protected function ecosystem(): Attribute
    {
        return Attribute::make(
            get: fn (): EcosystemEnum => $this->package->ecosystem ?? EcosystemEnum::Composer, // @pest-mutate-ignore package_id is a non-nullable FK with cascadeOnDelete — the relation can never be null
        );
    }

    /** @return Attribute<string, never> */
    protected function packageName(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->package->name ?? '', // @pest-mutate-ignore package_id is a non-nullable FK with cascadeOnDelete — the relation can never be null
        );
    }
}
