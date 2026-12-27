<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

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
        $caPath = storage_path('kantor-ai/certs/cacert.pem');
        if (is_file($caPath) && ! app()->runningUnitTests()) {
            $curCurl = (string) ini_get('curl.cainfo');
            $curOpenSsl = (string) ini_get('openssl.cafile');
            if ($curCurl === '' || ! is_file($curCurl)) {
                @ini_set('curl.cainfo', $caPath);
            }
            if ($curOpenSsl === '' || ! is_file($curOpenSsl)) {
                @ini_set('openssl.cafile', $caPath);
            }
            if (PHP_OS_FAMILY === 'Windows') {
                Http::globalOptions(['verify' => $caPath]);
            }
        }
    }
}
