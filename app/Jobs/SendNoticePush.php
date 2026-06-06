<?php

namespace App\Jobs;

use App\Models\Notice;
use App\Services\Notice\Contracts\FcmSender;
use App\Services\Notice\RecipientResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Fans out a published notice as FCM push, in batches, off the web request.
 * Safe to retry: resolution is idempotent and sends carry no side effects.
 */
class SendNoticePush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public Notice $notice) {}

    public function handle(RecipientResolver $resolver, FcmSender $sender): void
    {
        $tokens = $resolver->deviceTokens($this->notice);

        if ($tokens === []) {
            return;
        }

        // FCM HTTP v1 multicast caps at 500 tokens per request.
        foreach (array_chunk($tokens, 500) as $batch) {
            $sender->send($batch, $this->notice->title, $this->notice->body, [
                'notice_id' => (string) $this->notice->id,
                'scope' => $this->notice->scope->value,
            ]);
        }
    }
}
