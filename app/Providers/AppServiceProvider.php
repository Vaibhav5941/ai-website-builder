<?php

namespace App\Providers;

use App\Core\UrlGuard;
use App\Models\BusinessProject;
use App\Policies\BusinessProjectPolicy;
use App\Services\FactService;
use App\Services\Gemini\AiFactExtractor;
use App\Services\Research\RestrictedPlatformAdapter;
use App\Services\Research\WebPageAdapter;
use App\Services\ResearchService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UrlGuard::class, fn () => new UrlGuard);

        // Research providers: add or swap adapters here.
        $this->app->tag([WebPageAdapter::class, RestrictedPlatformAdapter::class], 'research.adapters');
        $this->app->bind(ResearchService::class, fn ($app) => new ResearchService(
            $app->make(FactService::class),
            $app->make(AiFactExtractor::class),
            $app->tagged('research.adapters'),
        ));
    }

    public function boot(): void
    {
        Gate::policy(BusinessProject::class, BusinessProjectPolicy::class);
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        $by = fn (Request $request) => (string) ($request->user()?->id ?? $request->ip());
        RateLimiter::for('register', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('ai', fn (Request $r) => [Limit::perMinute(8)->by('m'.$by($r)), Limit::perDay(150)->by('d'.$by($r))]);
        RateLimiter::for('research', fn (Request $r) => Limit::perMinute(4)->by($by($r)));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(30)->by($by($r)));
        RateLimiter::for('public', fn (Request $r) => Limit::perMinute(240)->by($r->ip()));
    }
}
