<?php

use App\Actions\CreateAuditViolation;
use App\Contracts\ArtifactRepository;
use App\Events\Audit\AuditCompleted;
use App\Events\Audit\AuditReportReady;
use App\Jobs\ProcessAuditArtifacts;
use App\Models\Audit;
use App\Models\User;
use App\Value\AxeResult;
use App\Value\RedisStreamData;
use App\Value\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->audit = Audit::create([
        'user_id' => User::factory()->create()->id,
        'url' => 'https://example.com',
        'domain' => 'example.com',
        'status' => Status::Completed,
        'crawler_id' => 'crawler-1',
        'completed_at' => now(),
    ]);
});

test('the crawler completion message is not sent to browsers', function () {
    $event = new AuditCompleted(new RedisStreamData('1', 's', 'audit.completed', ['auditId' => 'crawler-1'], '1', 0));

    expect($event->broadcastWhen())->toBeFalse();
});

test('browsers are told the audit is complete only after its results are imported', function () {
    $this->mock(ArtifactRepository::class)->shouldReceive('getAxeResults')->andReturn([
        AxeResult::fromArray([
            'auditId' => 'crawler-1',
            'pageUrl' => 'https://example.com',
            'violations' => [[
                'id' => 'image-alt',
                'impact' => 'critical',
                'tags' => [],
                'description' => '',
                'help' => '',
                'helpUrl' => '',
                'nodes' => [['html' => '<img>', 'target' => ['img'], 'failureSummary' => 'Fix', 'impact' => 'critical', 'any' => [], 'all' => [], 'none' => []]],
            ]],
        ]),
    ]);

    $violationsWhenAnnounced = null;
    Event::listen(AuditReportReady::class, function (AuditReportReady $event) use (&$violationsWhenAnnounced) {
        expect($event->broadcastAs())->toBe('audit.completed')
            ->and($event->broadcastOn()[0]->name)->toBe('audit-crawler-1-scanning');
        $violationsWhenAnnounced = $this->audit->violations()->count();
    });

    (new ProcessAuditArtifacts('crawler-1'))->handle(app(CreateAuditViolation::class), app(ArtifactRepository::class));

    expect($violationsWhenAnnounced)->toBe(1);
});

test('browsers are still told when importing the results fails', function () {
    Event::fake([AuditReportReady::class]);

    (new ProcessAuditArtifacts('crawler-1'))->failed(new RuntimeException('disk full'));

    Event::assertDispatched(AuditReportReady::class, fn ($event) => $event->crawlerId() === 'crawler-1');
});
