<?php

namespace App\Services\Notice;

use App\Jobs\SendNoticePush;
use App\Models\Notice;

/**
 * Orchestrates notice publication. Authorization (who may target which scope)
 * is the caller's responsibility — enforced before reaching this service.
 */
class NoticeService
{
    /**
     * Mark a notice published (if it isn't already) and queue the push fan-out.
     * The send NEVER runs inline — it is always dispatched to the queue.
     */
    public function publish(Notice $notice): Notice
    {
        if (! $notice->isPublished()) {
            $notice->forceFill(['published_at' => now()])->save();
        }

        SendNoticePush::dispatch($notice);

        return $notice;
    }
}
