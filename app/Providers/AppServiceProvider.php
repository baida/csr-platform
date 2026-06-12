<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Payment\AdyenPaymentGateway;
use App\Services\Payment\BankTransferPaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function () {
            return match (config('payment.gateway')) {
                'bank_transfer' => new BankTransferPaymentGateway,
                default => new AdyenPaymentGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(
                ($request->input('email') ?? '') . '|' . $request->ip()
            );
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(10)->by(
                ($request->input('email') ?? '') . '|' . $request->ip()
            );
        });

        RateLimiter::for('donations', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('sso-exchange', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('email') ?? '') . '|' . $request->ip()
            );
        });
    }
}
