<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateRfidDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = (string) config('attendance.rfid_device_token');
        if ($configuredToken === '') {
            return response()->json(['message' => 'RFID device authentication is not configured.'], 503);
        }

        $providedToken = (string) $request->bearerToken();
        if ($providedToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
