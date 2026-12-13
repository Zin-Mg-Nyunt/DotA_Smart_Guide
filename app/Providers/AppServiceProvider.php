<?php

namespace App\Providers;

use App\Domain\Catalog\VersionCatalog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request, so the version list is read once.
        $this->app->scoped(VersionCatalog::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
        $this->configureRateLimits();
        $this->configureErrorPages();
        $this->configureMail();
    }

    /**
     * Our own verification email, in the locale of the request that sends it.
     * The user's name is left out on purpose: anyone can register with any
     * address, so it must not be able to put text into a mail we send.
     */
    protected function configureMail(): void
    {
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject(__('mail.verify.subject', ['app' => config('app.name')]))
            ->view(['mail.verify-email', 'mail.verify-email-text'], [
                'url' => $url,
                'expiresInMinutes' => config('auth.verification.expire', 60),
            ]));
    }

    /**
     * Show "not found" inside the app, with the shared props.
     */
    protected function configureErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            if ($response->statusCode() !== 404 || $response->request->is('api/*')) {
                return null;
            }

            return $response->render('NotFound')->withSharedData();
        });
    }

    /**
     * Abilities for the registered-only and admin features (HLD section 3.2).
     * Guests are denied automatically because the user argument is required.
     */
    protected function configureGates(): void
    {
        $isVerified = fn (User $user): bool => $user->hasVerifiedEmail();

        Gate::define('view-build-recommendations', $isVerified);
        Gate::define('use-match-mode', $isVerified);
        Gate::define('compare-heroes', $isVerified);
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin);
    }

    protected function configureRateLimits(): void
    {
        RateLimiter::for('feedback', fn (Request $request): Limit => Limit::perHour(10)
            ->by((string) $request->user()?->id)
            ->response(fn () => back()->withErrors([
                'comment' => __('You have sent a lot of feedback. Please try again later.'),
            ])));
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

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
