<?php

namespace App\Services;

use App\Enums\EcosystemEnum;
use App\Models\Project;
use App\Notifications\AuditDiscrepancyNotification;
use Illuminate\Support\Facades\Log;

/**
 * Compares what the server-side audit just reported against what the client's own
 * audit reported on its last push. Both sides come from their reports, not from
 * vuln_findings: a finding is stored once per (package, version, advisory) with the
 * source that saw it first, so an advisory both sides agree on would otherwise look
 * like it was only found by one of them.
 */
class AuditDiscrepancyService
{
    /** @param  list<string>  $serverAdvisories  advisory ids from the server-side audit run */
    public function check(Project $project, EcosystemEnum $ecosystem, array $serverAdvisories): void
    {
        $clientAdvisories = $project->ecosystemState($ecosystem)->client_reported_advisories ?? [];

        // A client that reports no findings may simply not audit — nothing to compare against.
        if ($clientAdvisories === []) {
            return;
        }

        $onlyInServer = array_values(array_unique(array_diff($serverAdvisories, $clientAdvisories)));
        $onlyInClient = array_values(array_diff($clientAdvisories, $serverAdvisories));

        if ($onlyInServer === [] && $onlyInClient === []) {
            return;
        }

        $project->loadMissing('user'); // @pest-mutate-ignore defensive; Model::automaticallyEagerLoadRelationships() transparently loads it anyway if skipped
        $user = $project->user;

        if ($user === null) {
            return;
        }

        Log::info('AuditDiscrepancyService: client and server audits differ', [ // @pest-mutate-ignore logging not asserted in this test suite
            'project_uuid' => $project->uuid,
            'ecosystem' => $ecosystem->value,
            'only_in_server' => $onlyInServer,
            'only_in_client' => $onlyInClient,
        ]);

        $user->notify(new AuditDiscrepancyNotification(
            project: $project,
            ecosystem: $ecosystem,
            onlyInServer: $onlyInServer,
            onlyInClient: $onlyInClient,
        ));
    }
}
