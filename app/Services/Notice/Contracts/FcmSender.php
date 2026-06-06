<?php

namespace App\Services\Notice\Contracts;

/**
 * Sends a push message to a set of device tokens. Implemented by the real FCM
 * HTTP v1 client in Phase 2 (authenticated with a service-account key kept out
 * of git); Phase 1 uses a logging no-op so the queued fan-out path is real and
 * testable before any device exists.
 */
interface FcmSender
{
    /**
     * @param  list<string>  $deviceTokens
     * @param  array<string, string>  $data
     */
    public function send(array $deviceTokens, string $title, string $body, array $data = []): void;
}
