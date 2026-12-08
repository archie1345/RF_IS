<?php

namespace App\Providers;

use App\Models\TrainingSession;
use App\Policies\TrainingSessionPolicy;
use App\Services\Payments\Contracts\QrisPaymentGateway;
use App\Services\Payments\MidtransQrisPaymentGateway;
use App\Services\Payments\StaticQrisPaymentGateway;
use App\Services\PublicContactSettings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PublicContactSettings::class);

        $this->app->bind(QrisPaymentGateway::class, function ($app): QrisPaymentGateway {
            $driver = strtolower(trim((string) config('services.qris.driver', 'static')));

            return match ($driver) {
                'midtrans' => $app->make(MidtransQrisPaymentGateway::class),
                default => $app->make(StaticQrisPaymentGateway::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();

        Gate::policy(TrainingSession::class, TrainingSessionPolicy::class);
        Route::model('session', TrainingSession::class);
        if (app()->environment(['production', 'staging']) || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->environment(['production', 'staging'])
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }

    /**
     * Configure application rate limiters.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('qr-scan', function (Request $request): Limit {
            $actor = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(30)->by('qr-scan:'.$actor);
        });
    }
}
