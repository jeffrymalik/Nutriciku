<?php

namespace App\Providers;

use App\Services\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        // Web Next.js memanggil API dari servernya, jadi IP sama untuk semua pelanggan.
        // Batas utama memakai email; batas IP dibuat longgar.
        RateLimiter::for('auth', fn (Request $r) => [
            Limit::perMinute(5)->by($r->path().'|'.Str::lower((string) $r->input('email'))),
            Limit::perMinute(200)->by($r->ip()),
        ]);
        RateLimiter::for('api', fn (Request $r) => $r->user('sanctum')
            ? Limit::perMinute(120)->by('u'.$r->user('sanctum')->id)
            : Limit::perMinute(600)->by($r->ip()));
    }
}
