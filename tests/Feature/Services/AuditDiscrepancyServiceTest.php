<?php

use App\Enums\EcosystemEnum;
use App\Models\Project;
use App\Models\ProjectEcosystem;
use App\Models\User;
use App\Notifications\AuditDiscrepancyNotification;
use App\Services\AuditDiscrepancyService;
use Illuminate\Support\Facades\Notification;

/** @param  list<string>|null  $clientAdvisories */
function checkerProject(?array $clientAdvisories): Project
{
    $project = Project::factory()->create(['user_id' => User::factory()->create()->id]);

    ProjectEcosystem::factory()->create([
        'project_id' => $project->id,
        'ecosystem' => EcosystemEnum::Composer,
        'client_reported_advisories' => $clientAdvisories,
    ]);

    return $project;
}

test('notifies with what each side found that the other did not', function (): void {
    Notification::fake();
    $project = checkerProject(['GHSA-client-1', 'GHSA-shared', 'GHSA-client-2']);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-server-1', 'GHSA-shared', 'GHSA-server-2', 'GHSA-server-1']);

    Notification::assertSentTo(
        $project->user,
        AuditDiscrepancyNotification::class,
        function (AuditDiscrepancyNotification $n): bool {
            expect($n->onlyInServer)->toBe(['GHSA-server-1', 'GHSA-server-2'])
                ->and($n->onlyInClient)->toBe(['GHSA-client-1', 'GHSA-client-2'])
                ->and($n->ecosystem)->toBe(EcosystemEnum::Composer);

            return true;
        }
    );
});

test('notifies when only the server side has an extra advisory', function (): void {
    Notification::fake();
    $project = checkerProject(['GHSA-shared']);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-shared', 'GHSA-server-only']);

    Notification::assertSentTo(
        $project->user,
        AuditDiscrepancyNotification::class,
        fn (AuditDiscrepancyNotification $n): bool => $n->onlyInServer === ['GHSA-server-only'] && $n->onlyInClient === []
    );
});

test('notifies when only the client side has an extra advisory', function (): void {
    Notification::fake();
    $project = checkerProject(['GHSA-shared', 'GHSA-client-only']);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-shared']);

    Notification::assertSentTo(
        $project->user,
        AuditDiscrepancyNotification::class,
        fn (AuditDiscrepancyNotification $n): bool => $n->onlyInServer === [] && $n->onlyInClient === ['GHSA-client-only']
    );
});

test('no notification when both audits report the same advisories', function (): void {
    Notification::fake();
    $project = checkerProject(['GHSA-a', 'GHSA-b']);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-b', 'GHSA-a']);

    Notification::assertNothingSent();
});

test('no notification when the client reported no findings', function (?array $clientAdvisories): void {
    Notification::fake();
    $project = checkerProject($clientAdvisories);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-server-only']);

    Notification::assertNothingSent();
})->with([[null], [[]]]);

test('no notification when the project never pushed the ecosystem', function (): void {
    Notification::fake();
    $project = Project::factory()->create(['user_id' => User::factory()->create()->id]);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-server-only']);

    Notification::assertNothingSent();
});

test('only compares against the client report of the audited ecosystem', function (): void {
    Notification::fake();
    $project = checkerProject(['GHSA-shared']);
    ProjectEcosystem::factory()->create([
        'project_id' => $project->id,
        'ecosystem' => EcosystemEnum::Npm,
        'client_reported_advisories' => ['GHSA-npm-only'],
    ]);

    (new AuditDiscrepancyService)->check($project, EcosystemEnum::Composer, ['GHSA-shared']);

    Notification::assertNothingSent();
});
