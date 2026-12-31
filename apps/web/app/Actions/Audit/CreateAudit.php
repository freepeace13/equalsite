<?php

namespace App\Actions\Audit;

use App\AggregateRoots\AuditAggregateRoot;
use App\Contracts\Spider;
use App\Exceptions\Audit\AuditInProgressException;
use App\Exceptions\Audit\DomainBlockedException;
use App\Exceptions\Audit\RescanTooSoonException;
use App\Models\Audit;
use App\Models\DomainBlock;
use App\Models\User;
use App\Support\Spider\EnqueueStrategy;
use App\Support\Spider\SpiderOptions;
use App\Value\CrawlDepth;

class CreateAudit
{
    public function __construct(
        protected Spider $spider,
    ) {}

    /**
     * @param  array{crawlDepth?: int, include?: ?string, exclude?: ?string, sameDomain?: bool}  $settings
     */
    public function create(User $user, string $url, array $settings = []): Audit
    {
        $this->assertDomainNotBlocked($url);
        $this->assertRescanAllowed($user, $url);

        $depth = isset($settings['crawlDepth'])
            ? CrawlDepth::from((int) $settings['crawlDepth'])
            : CrawlDepth::Standard;

        $spiderOptions = SpiderOptions::make([$url])->setOptions([
            'maxPages' => config('spider.page_cap'),
            'captureScreenshot' => false,
            'enqueueLinks' => true,
            'enqueueStrategy' => filter_var($settings['sameDomain'] ?? true, FILTER_VALIDATE_BOOLEAN)
                ? EnqueueStrategy::SameDomain
                : EnqueueStrategy::All,
            'maxDepth' => $depth->value,
            'includeGlobs' => $this->parsePatterns($settings['include'] ?? null),
            'excludeGlobs' => $this->parsePatterns($settings['exclude'] ?? null),
        ]);

        $response = $this->spider->create($spiderOptions);

        AuditAggregateRoot::retrieve($response['id'])
            ->create($user->id, $url, parse_url($url, PHP_URL_HOST), $spiderOptions->toArray())
            ->persist();

        return Audit::findById($response['id']);
    }

    /**
     * @throws DomainBlockedException
     */
    protected function assertDomainNotBlocked(string $url): void
    {
        $domain = parse_url($url, PHP_URL_HOST);

        if ($domain && DomainBlock::isBlocked($domain)) {
            throw new DomainBlockedException($domain);
        }
    }

    /**
     * @throws AuditInProgressException
     * @throws RescanTooSoonException
     */
    protected function assertRescanAllowed(User $user, string $url): void
    {
        $domain = parse_url($url, PHP_URL_HOST);

        $lastAudit = $user->audits()
            ->where('domain', $domain)
            ->latest()
            ->first();

        // A second concurrent scan of the same domain is blocked regardless of
        // the rescan-frequency cap below.
        if ($lastAudit && $lastAudit->isActive()) {
            throw new AuditInProgressException;
        }

        $minutes = config('spider.rescan_frequency_minutes');

        if ($minutes > 0 && $lastAudit && $lastAudit->created_at->isAfter(now()->subMinutes($minutes))) {
            throw new RescanTooSoonException($lastAudit->created_at->addMinutes($minutes));
        }
    }

    /**
     * @return list<string>
     */
    protected function parsePatterns(?string $patterns): array
    {
        if (! $patterns) {
            return [];
        }

        return collect(explode(',', $patterns))
            ->map(fn (string $pattern) => trim($pattern))
            ->filter()
            ->values()
            ->all();
    }
}
