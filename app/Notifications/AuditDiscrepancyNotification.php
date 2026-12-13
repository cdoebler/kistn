<?php

namespace App\Notifications;

use App\Enums\EcosystemEnum;
use App\Models\Project;
use App\Models\VulnFinding;
use App\ValueObjects\AdvisoryIdValueObject;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuditDiscrepancyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $onlyInServer
     * @param  list<string>  $onlyInClient
     */
    public function __construct(
        public readonly Project $project,
        public readonly EcosystemEnum $ecosystem,
        public readonly array $onlyInServer,
        public readonly array $onlyInClient,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject((string) __('Audit discrepancy — :project (:ecosystem)', [
                'project' => $this->project->name,
                'ecosystem' => $this->ecosystem->value,
            ]))
            ->view('mail.notifications.audit-discrepancy', [
                'project' => $this->project,
                'ecosystem' => $this->ecosystem,
                'onlyInServer' => $this->describe($this->onlyInServer),
                'onlyInClient' => $this->describe($this->onlyInClient),
            ]);
    }

    /**
     * Looked up at send time: the ids are all the notification carries, and the details
     * may only have been stored by the very audit run that triggered it.
     *
     * @param  list<string>  $advisoryIds
     * @return list<array{advisory_id: string, advisory_url: ?string, title: ?string, cve_id: ?string, severity: ?string}>
     */
    private function describe(array $advisoryIds): array
    {
        $known = VulnFinding::query()
            ->whereIn('advisory_id', $advisoryIds)
            ->get(['advisory_id', 'title', 'cve_id', 'severity'])
            ->keyBy('advisory_id');

        return array_map(function (string $advisoryId) use ($known): array {
            $finding = $known->get($advisoryId);

            return [
                'advisory_id' => $advisoryId,
                'advisory_url' => (new AdvisoryIdValueObject($advisoryId))->url(),
                'title' => $finding?->title,
                'cve_id' => $finding?->cve_id,
                'severity' => $finding?->severity->value,
            ];
        }, $advisoryIds);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'project_uuid' => $this->project->uuid,
            'project_name' => $this->project->name,
            'ecosystem' => $this->ecosystem->value,
            'only_in_server' => $this->onlyInServer,
            'only_in_client' => $this->onlyInClient,
        ];
    }
}
