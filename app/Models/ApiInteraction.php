<?php

namespace App\Models;

use Database\Factories\ApiInteractionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

#[Fillable([
    'project_id',
    'token_id',
    'endpoint',
    'ecosystem',
    'hash_matched',
    'status',
    'occurred_at',
])]
#[WithoutTimestamps]
class ApiInteraction extends Model
{
    /** @use HasFactory<ApiInteractionFactory> */
    use HasFactory;

    /** @return array<string, string> */
    #[\Override]
    protected function casts(): array
    {
        return [
            'hash_matched' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * Logs one API call. `$endpoint` is the route literal, e.g. "POST /api/projects/{id}/files".
     */
    public static function record(Request $request, Project $project, string $endpoint, string $status): void
    {
        /** @var Project $authenticatedProject */
        $authenticatedProject = $request->user();

        self::create([
            'project_id' => $project->id,
            'token_id' => $authenticatedProject->currentAccessToken()->id,
            'endpoint' => $endpoint,
            'ecosystem' => null,
            'hash_matched' => null,
            'status' => $status,
            'occurred_at' => now(),
        ]);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<PersonalAccessToken, $this> */
    public function token(): BelongsTo
    {
        return $this->belongsTo(PersonalAccessToken::class, 'token_id');
    }
}
