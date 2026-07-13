<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAlexaToken
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Alexa sends the OAuth 2.0 access token inside the JSON payload rather than HTTP headers.
        $directive = $request->input('directive');
        $token = null;

        if ($directive) {
            $endpoint = $directive['endpoint'] ?? null;
            $payload = $directive['payload'] ?? null;

            if (isset($endpoint['scope']['token'])) {
                $token = $endpoint['scope']['token'];
            } elseif (isset($payload['scope']['token'])) {
                $token = $payload['scope']['token'];
            } elseif (isset($payload['grantee']['token'])) {
                $token = $payload['grantee']['token'];
            }
        }

        if ($token) {
            $request->headers->set('Authorization', 'Bearer ' . $token);
        }

        return $next($request);
    }
}
