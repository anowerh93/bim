<?php

namespace App\Services\Notice;

use App\Services\Notice\Contracts\FcmSender;
use Illuminate\Support\Facades\Log;

/**
 * Phase 1 sender: records what *would* be pushed, without contacting FCM.
 * Replaced by the real HTTP v1 client in Phase 2.
 */
class LogFcmSender implements FcmSender
{
    public function send(array $deviceTokens, string $title, string $body, array $data = []): void
    {
        if ($deviceTokens === []) {
            return;
        }

        Log::channel('push')->info('FCM push (logged, not sent)', [
            'recipients' => count($deviceTokens),
            'title' => $title,
            'data' => $data,
        ]);
    }
}
