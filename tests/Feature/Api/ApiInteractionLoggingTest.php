<?php

use App\Models\ApiInteraction;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

test('every project API call writes one api_interactions row', function (string $method, string $path, array $data, string $endpoint, int $status): void {
    Queue::fake();
    Storage::fake('local');
    $project = Project::factory()->create(['user_id' => User::factory()->create()->id]);
    $newToken = $project->createToken('test');

    $this->withToken($newToken->plainTextToken)
        ->json($method, "/api/projects/{$project->uuid}/{$path}", $data)
        ->assertStatus($status);

    $interaction = ApiInteraction::sole();
    expect($interaction->project_id)->toBe($project->id)
        ->and($interaction->token_id)->toBe($newToken->accessToken->id)
        ->and($interaction->endpoint)->toBe($endpoint)
        ->and($interaction->status)->toBe((string) $status)
        ->and($interaction->ecosystem)->toBeNull()
        ->and($interaction->hash_matched)->toBeNull()
        ->and($interaction->occurred_at)->not->toBeNull();
})->with([
    'hashes' => ['GET', 'hashes', [], 'GET /api/projects/{id}/hashes', 200],
    'inventory' => ['POST', 'inventory', ['ecosystems' => ['npm' => ['packages' => [], 'findings' => []]]], 'POST /api/projects/{id}/inventory', 202],
    'files' => fn (): array => ['POST', 'files', ['package_json' => UploadedFile::fake()->createWithContent('package.json.gz', (string) gzencode('{}'))], 'POST /api/projects/{id}/files', 202],
    'preflight' => ['POST', 'preflight/wp', ['packages' => [['ecosystem' => 'wp-plugin', 'name' => 'akismet', 'version' => '5.3.1']]], 'POST /api/projects/{id}/preflight/wp', 200],
]);

test('rejected API calls write no api_interactions row', function (): void {
    $project = Project::factory()->create(['user_id' => User::factory()->create()->id]);

    $this->withToken($project->createToken('test')->plainTextToken)
        ->postJson("/api/projects/{$project->uuid}/files", [])
        ->assertUnprocessable();

    expect(ApiInteraction::count())->toBe(0);
});
