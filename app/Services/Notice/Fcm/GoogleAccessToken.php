<?php

namespace App\Services\Notice\Fcm;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Mints (and caches) a short-lived OAuth2 access token for the FCM HTTP v1 API
 * from a Google service-account key, using the JWT-bearer grant. No external
 * package required — the assertion is signed with openssl.
 *
 * The service-account JSON is loaded from a path outside git (see config/services).
 */
class GoogleAccessToken
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const CACHE_KEY = 'fcm.access_token';

    /**
     * @param  array{client_email: string, private_key: string, token_uri?: string}  $credentials
     */
    public function __construct(private array $credentials) {}

    public function get(): string
    {
        // Tokens last 1h; cache a little under that.
        return Cache::remember(self::CACHE_KEY, 3300, fn () => $this->mint());
    }

    private function mint(): string
    {
        $tokenUri = $this->credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token';

        $response = Http::asForm()->post($tokenUri, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $this->assertion($tokenUri),
        ])->throw();

        return (string) $response->json('access_token');
    }

    private function assertion(string $audience): string
    {
        $now = time();

        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url(json_encode([
            'iss' => $this->credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => $audience,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signingInput = "{$header}.{$claims}";
        openssl_sign($signingInput, $signature, $this->credentials['private_key'], OPENSSL_ALGO_SHA256);

        return "{$signingInput}.".$this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($value));
    }
}
