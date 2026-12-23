<?php

namespace App\Providers;

use App\Builders\ResponseBuilder;
use App\Builders\UploadBuilder;
use App\Services\ResponseService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Enums\RoleEnum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('api-response', function () {
            return new ResponseBuilder();
        });

        $this->app->singleton('api-upload', function () {
            return new UploadBuilder();
        });

        Gate::before(fn($user) => $user->hasRole(RoleEnum::ADMIN->value) ? true : null);
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));
            $bloqueado = fn (Request $request, array $headers) => ResponseService::error(
                'Muitas tentativas de login. Aguarde um minuto e tente novamente.',
                429
            )->withHeaders($headers);

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip())->response($bloqueado),
                Limit::perMinute(20)->by($request->ip())->response($bloqueado),
            ];
        });
    }
}
