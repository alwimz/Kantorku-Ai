<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLocalhostOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            in_array($request->ip(), ['127.0.0.1', '::1'], true),
            403,
            'EDY Patch Auto-Hub hanya dapat diakses secara lokal.'
        );

        return $next($request);
    }
}
