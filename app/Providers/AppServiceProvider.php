<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Notice\Contracts\FcmSender;
use App\Services\Notice\Fcm\FcmHttpSender;
use App\Services\Notice\Fcm\GoogleAccessToken;
use App\Services\Notice\LogFcmSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Use the real FCM HTTP v1 sender when configured (project id + a
        // readable service-account key); otherwise log pushes (dev/Phase 1).
        $this->app->bind(FcmSender::class, function () {
            $config = config('services.fcm');

            if (! empty($config['project_id']) && ! empty($config['credentials']) && is_file($config['credentials'])) {
                $credentials = json_decode((string) file_get_contents($config['credentials']), true);

                return new FcmHttpSender(new GoogleAccessToken($credentials), $config['project_id']);
            }

            return new LogFcmSender;
        });
    }

    public function boot(): void
    {
        // Strict login throttle: 5 attempts/min keyed by identifier + IP, so a
        // single account or a single source can't be brute-forced.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('identifier')).'|'.$request->ip());

            return [Limit::perMinute(5)->by($key)];
        });

        // Authority (admin) is the institute superuser: full access to every
        // model. Everyone else is denied by default and granted narrowly by
        // per-model policies in later slices (returning null defers to them).
        Gate::before(fn (User $user, string $ability) => $user->isAdmin() ? true : null);
    }
}
