<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // N+1クエリを開発・テスト中に検出する。
        Model::preventLazyLoading(! $this->app->isProduction());

        // パスワードの総当たりを防ぐ。アカウントごとと、接続元ごとの両方で数える。
        RateLimiter::for('admin-login', function (Request $request): array {
            $email = $request->input('email');

            return [
                Limit::perMinute(5)->by('email:'.(is_string($email) ? Str::lower($email) : '').'|'.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });
    }
}
