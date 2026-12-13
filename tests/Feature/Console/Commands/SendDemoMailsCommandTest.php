<?php

use App\Console\Commands\SendDemoMailsCommand;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

test('sends every demo mail synchronously instead of queueing it', function (): void {
    Queue::fake();
    Event::fake([MessageSent::class]);
    config(['mail.default' => 'array']);

    $this->artisan(SendDemoMailsCommand::class, ['email' => 'demo@example.com'])->assertSuccessful();

    Queue::assertNothingPushed();
    Event::assertDispatched(MessageSent::class);
});
