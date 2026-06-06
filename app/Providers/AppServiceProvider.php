<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Notice\Contracts\FcmSender;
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
        // Phase 1 logs pushes instead of sending them. Phase 2 swaps this for
        // the real FCM HTTP v1 client (authenticated with the service-account key).
        $this->app->bind(
            FcmSender::class,
            LogFcmSender::class,
        );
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
