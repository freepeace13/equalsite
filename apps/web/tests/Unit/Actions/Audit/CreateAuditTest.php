<?php

use App\Actions\Audit\CreateAudit;
use App\Contracts\Spider;
use App\Exceptions\Audit\AuditInProgressException;
use App\Exceptions\Audit\DomainBlockedException;
use App\Exceptions\Audit\RescanTooSoonException;
use App\Models\DomainBlock;
use App\Models\User;
use App\Value\CrawlDepth;
use App\Value\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * These call CreateAudit directly rather than through POST /audit, bypassing
 * AuditPolicy::create() (which only enforces the one-audit-in-flight rule).
 * See tests/Feature/Audit/StoreControllerTest.php for the full HTTP-level
 * interaction between the policy and these action-level rules.
 */
test('an account is blocked from re-scanning the same domain inside the 1hr window', function () {
    $user = User::factory()->create();
    makeUserAudit($user, 'first-scan', 'acme.com', Status::Completed);

    $action = new CreateAudit(Mockery::mock(Spider::class));

    expect(fn () => $action->create($user, 'https://acme.com'))
        ->toThrow(RescanTooSoonException::class);
});

test('the re-scan exception carries the timestamp the next scan becomes available', function () {
    $user = User::factory()->create();
    $lastAudit = makeUserAudit($user, 'first-scan', 'acme.com', Status::Completed);
    $lastAudit->forceFill(['created_at' => now()->subMinutes(2)])->save();

    $action = new CreateAudit(Mockery::mock(Spider::class));

    try {
        $action->create($user, 'https://acme.com');
        test()->fail('Expected RescanTooSoonException to be thrown.');
    } catch (RescanTooSoonException $e) {
        expect($e->availableAt->isFuture())->toBeTrue()
            ->and($e->availableAt->diffInMinutes(now()))->toBeLessThanOrEqual(58);
    }
});

test('an account is blocked from re-scanning a domain that already has an active audit', function () {
    $user = User::factory()->create();
    makeUserAudit($user, 'first-scan', 'acme.com', Status::Started);

    $action = new CreateAudit(Mockery::mock(Spider::class));

    expect(fn () => $action->create($user, 'https://acme.com'))
        ->toThrow(AuditInProgressException::class);
});

test('an account is allowed to re-scan again once the 1h window has elapsed', function () {
    $user = User::factory()->create();
    $lastAudit = makeUserAudit($user, 'first-scan', 'acme.com', Status::Completed);
    $lastAudit->forceFill(['created_at' => now()->subHours(2)])->save();

    $spider = Mockery::mock(Spider::class);
    $spider->shouldReceive('create')->once()->andReturn(['id' => 'second-scan']);

    $audit = (new CreateAudit($spider))->create($user, 'https://acme.com');

    expect($audit->crawler_id)->toBe('second-scan');
});

test('an account can audit any number of different sites', function () {
    $user = User::factory()->create();
    makeUserAudit($user, 'site-1', 'acme.com', Status::Completed);
    makeUserAudit($user, 'site-2', 'beta.com', Status::Completed);

    $spider = Mockery::mock(Spider::class);
    $spider->shouldReceive('create')->once()->andReturn(['id' => 'third-site']);

    $audit = (new CreateAudit($spider))->create($user, 'https://gamma.com');

    expect($audit->crawler_id)->toBe('third-site');
});

test('a re-scan frequency of 0 allows re-scanning immediately', function () {
    config(['spider.rescan_frequency_minutes' => 0]);
    $user = User::factory()->create();
    makeUserAudit($user, 'first-scan', 'acme.com', Status::Completed);

    $spider = Mockery::mock(Spider::class);
    $spider->shouldReceive('create')->once()->andReturn(['id' => 'second-scan']);

    $audit = (new CreateAudit($spider))->create($user, 'https://acme.com');

    expect($audit->crawler_id)->toBe('second-scan');
});

test('an account is blocked from scanning a domain on the block list', function () {
    DomainBlock::create(['domain' => 'blocked-example.com']);
    $user = User::factory()->create();

    $action = new CreateAudit(Mockery::mock(Spider::class));

    expect(fn () => $action->create($user, 'https://blocked-example.com'))
        ->toThrow(DomainBlockedException::class);
});

test('a domain that is not on the block list is unaffected', function () {
    DomainBlock::create(['domain' => 'blocked-example.com']);
    $user = User::factory()->create();

    $spider = Mockery::mock(Spider::class);
    $spider->shouldReceive('create')->once()->andReturn(['id' => 'not-blocked']);

    $audit = (new CreateAudit($spider))->create($user, 'https://acme.com');

    expect($audit->crawler_id)->toBe('not-blocked');
});

test('captureScreenshot is always sent as false', function () {
    $user = User::factory()->create();

    $spider = Mockery::mock(Spider::class);
    $spider->shouldReceive('create')
        ->once()
        ->withArgs(fn ($options) => $options->toArray()['options']['captureScreenshot'] === false)
        ->andReturn(['id' => 'capture-screenshot-check']);

    $audit = (new CreateAudit($spider))->create($user, 'https://acme.com');

    expect($audit->crawler_id)->toBe('capture-screenshot-check');
});

test('the spider request parameters are stored on the audit as custom_data.request_params', function () {
    $user = User::factory()->create();

    $spider = Mockery::mock(Spider::class);
    $spider->shouldReceive('create')
        ->once()
        ->andReturn(['id' => 'request-params-check']);

    $audit = (new CreateAudit($spider))->create($user, 'https://acme.com', ['crawlDepth' => CrawlDepth::Deep->value]);

    expect($audit->getCustomData('request_params'))->toEqual([
        'urls' => ['https://acme.com'],
        'options' => [
            'maxPages' => config('spider.page_cap'),
            'enqueueLinks' => true,
            'enqueueStrategy' => 'same-domain',
            'maxDepth' => CrawlDepth::Deep->value,
            'includeGlobs' => [],
            'excludeGlobs' => [],
            'captureScreenshot' => false,
        ],
    ]);
});
