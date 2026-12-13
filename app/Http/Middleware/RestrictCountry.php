<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictCountry
{
    /**
     * Restrict production requests to allowed Cloudflare CF-IPCountry codes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction() || $request->is('up')) {
            return $next($request);
        }

        $allowed = array_filter(array_map(
            static fn (string $code): string => strtoupper(trim($code)),
            explode(',', (string) env('ALLOWED_COUNTRIES', 'KH'))
        ));

        $country = strtoupper((string) $request->header('CF-IPCountry', ''));

        if (! in_array($country, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
