<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Local-only auto-login convenience middleware.
 * Strictly guarded so it NEVER runs outside APP_ENV=local, NEVER runs without
 * explicit LOCAL_AUTO_LOGIN=true, NEVER runs behind proxy/tunnel headers, and
 * ONLY authenticates loopback or private RFC1918 LAN IPs.
 */
class LocalAutoLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            app()->environment('local')
            && (bool) config('app.local_auto_login', false)
            && $this->isDirectLocalOrLanRequest($request)
            && ! Auth::check()
            && ! $request->is('logout')
        ) {
            $admin = User::query()->where('is_admin', true)->orderBy('id')->first();
            if ($admin !== null) {
                Auth::login($admin, remember: true);
            }
        }

        return $next($request);
    }

    private function isDirectLocalOrLanRequest(Request $request): bool
    {
        if ($request->headers->has('CF-Connecting-IP') || $request->headers->has('X-Forwarded-For')) {
            return false;
        }

        $ip = (string) ($request->server('REMOTE_ADDR') ?? $request->ip());

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        // Loopback or private/reserved LAN range (127.x, ::1, 192.168.x.x, 10.x.x.x, 172.16-31.x.x).
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
