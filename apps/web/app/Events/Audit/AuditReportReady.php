<?php

namespace App\Events\Audit;

use App\Models\Audit;
use App\Value\RedisStreamData;

/**
 * Tells browsers that an audit is complete, once its report can be opened.
 *
 * The crawler's own completion message arrives before the status is saved and the
 * results are imported, so it is not broadcast. This one uses the same event name.
 *
 * @see { CompletedPayload } from '@equalsite/types'
 */
class AuditReportReady extends BaseEvent
{
    public static function forAudit(Audit $audit): self
    {
        return new self(new RedisStreamData(
            id: $audit->crawler_id,
            streamName: '',
            type: 'audit.completed',
            payload: ['auditId' => $audit->crawler_id],
            version: '1',
            timestamp: (int) ($audit->completed_at ?? now())->getTimestampMs(),
        ));
    }

    public function broadcastData(RedisStreamData $stream): array
    {
        return $stream->payload;
    }
}
