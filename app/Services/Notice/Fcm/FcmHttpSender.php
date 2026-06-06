<?php

namespace App\Services\Notice\Fcm;

use App\Models\User;
use App\Services\Notice\Contracts\FcmSender;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Real FCM HTTP v1 sender. Authenticates with a service-account access token and
 * delivers one message per token (HTTP v1 has no multicast). Tokens FCM reports
 * as unregistered/invalid are cleaned from users so we stop sending to them.
 */
class FcmHttpSender implements FcmSender
{
    /** FCM error statuses meaning the token is dead and should be removed. */
    private const DEAD_TOKEN_STATUSES = ['NOT_FOUND', 'UNREGISTERED', 'INVALID_ARGUMENT'];

    public function __construct(
        private GoogleAccessToken $accessToken,
        private string $projectId,
    ) {}

    public function send(array $deviceTokens, string $title, string $body, array $data = []): void
    {
        if ($deviceTokens === []) {
            return;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
        $bearer = $this->accessToken->get();
        $invalid = [];

        foreach ($deviceTokens as $token) {
            $response = Http::withToken($bearer)->post($url, [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => array_map('strval', $data),
                ],
            ]);

            if ($response->successful()) {
                continue;
            }

            if (in_array($response->json('error.status'), self::DEAD_TOKEN_STATUSES, true)) {
                $invalid[] = $token;
            } else {
                Log::channel('push')->warning('FCM send failed', [
                    'status' => $response->status(),
                    'error' => $response->json('error.status'),
                ]);
            }
        }

        if ($invalid !== []) {
            User::query()->whereIn('fcm_token', $invalid)->update(['fcm_token' => null]);
            Log::channel('push')->info('Cleared invalid FCM tokens', ['count' => count($invalid)]);
        }
    }
}
