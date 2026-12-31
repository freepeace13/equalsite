<?php

use App\Contracts\Spider;
use App\Exceptions\Spider\SpiderUnavailableException;
use App\Exceptions\Spider\SpiderValidationException;
use App\Models\Audit;
use App\Models\DomainBlock;
use App\Models\User;
use App\Support\Spider\SpiderOptions;
use App\Value\Status;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

uses(RefreshDatabase::class);

function fakeSpider(string $crawlerId = 'crawler-123'): void
{
    test()->mock(Spider::class)
        ->shouldReceive('create')
        ->once()
        ->andReturn(['id' => $crawlerId]);
}

/**
 * Same as fakeSpider(), but captures the SpiderOptions the action actually
 * built — the only way to assert the maxPages/maxDepth the
 * crawler was told to use, since CreateAudit doesn't return them.
 */
function fakeSpiderCapturing(string $crawlerId, ?SpiderOptions &$capturedOptions): void
{
    test()->mock(Spider::class)
        ->shouldReceive('create')
        ->once()
        ->withArgs(function (SpiderOptions $options) use (&$capturedOptions) {
            $capturedOptions = $options;

            return true;
        })
        ->andReturn(['id' => $crawlerId]);
}

test('guests are redirected to login', function () {
    $this->post(route('audit.store'), ['url' => 'https://example.com'])
        ->assertRedirect(route('login'));
});

test('an authenticated user submitting a url creates an audit owned by their own account', function () {
    fakeSpider('crawler-owned');
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://example.com']),
    );

    $audit = Audit::findById('crawler-owned');

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($user->id);

    $response->assertRedirect(route('audit.progress', ['id' => 'crawler-owned']));
});

test('the page cap matches config/spider.php', function () {
    $capturedOptions = null;
    fakeSpiderCapturing('crawler-pages', $capturedOptions);
    $user = User::factory()->create();

    $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://example.com']),
    );

    expect($capturedOptions->getOptions()['maxPages'])->toBe(config('spider.page_cap'));
});

test('the requested crawl depth is honored', function () {
    $capturedOptions = null;
    fakeSpiderCapturing('crawler-depth', $capturedOptions);
    $user = User::factory()->create();

    $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://example.com', 'crawlDepth' => 5]),
    );

    expect($capturedOptions->getOptions()['maxDepth'])->toBe(5);
});

test('a site can be re-scanned once the re-scan window has passed', function () {
    fakeSpider('crawler-first');
    $user = User::factory()->create();

    $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://acme.com']),
    );

    Audit::findById('crawler-first')->forceFill([
        'status' => Status::Completed,
        'created_at' => now()->subHours(30), // well outside the rescan window
    ])->save();

    fakeSpider('crawler-second');

    $response = $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://acme.com']),
    );

    $response->assertRedirect(route('audit.progress', ['id' => 'crawler-second']));
    expect(Audit::findById('crawler-second'))->not->toBeNull();
});

test('re-scanning a site within the re-scan window is denied with a validation-style error', function () {
    fakeSpider('crawler-recent');
    $user = User::factory()->create();

    $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://acme.com']),
    );

    Audit::findById('crawler-recent')->forceFill(['status' => Status::Completed])->save();

    // No 2nd Spider::create expectation is set — the request should never
    // reach the crawler if it's denied by the re-scan rule.
    $response = $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://acme.com']),
    );

    $response->assertRedirect()->assertSessionHasErrors('url');
});

test('a spider validation failure is reported and surfaced as a form error, not a 500', function () {
    $user = User::factory()->create();

    $response = new Response(new Psr7Response(400, [], json_encode([
        'error' => 'Invalid request body',
        'message' => 'The request failed validation.',
        'errors' => [['field' => 'options.maxPages', 'message' => 'options.maxPages is required.']],
    ])));

    test()->mock(Spider::class)
        ->shouldReceive('create')
        ->once()
        ->andThrow(SpiderValidationException::fromResponse(new RequestException($response)));

    $result = $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://example.com']),
    );

    $result->assertRedirect()->assertSessionHasErrors('url');
    expect(Audit::query()->count())->toBe(0);
});

test('a spider connection failure is reported and surfaced as a form error, not a 500', function () {
    $user = User::factory()->create();

    test()->mock(Spider::class)
        ->shouldReceive('create')
        ->once()
        ->andThrow(SpiderUnavailableException::fromConnectionFailure(new ConnectionException('Connection refused')));

    $result = $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://example.com']),
    );

    $result->assertRedirect()->assertSessionHasErrors('url');
    expect(Audit::query()->count())->toBe(0);
});

test('submitting a url for a blocked domain is denied with a validation-style error, not a 403', function () {
    DomainBlock::create(['domain' => 'blocked-example.com']);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(
        route('audit.store'),
        validAuditPayload(['url' => 'https://blocked-example.com']),
    );

    $response->assertRedirect()->assertSessionHasErrors('url');
    expect(Audit::query()->count())->toBe(0);
});
