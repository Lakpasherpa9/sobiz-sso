<?php

namespace Sobiz\LaravelSSO\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

class JWTVerificationService
{
    /**
     * Verify and decode JWT
     */
    public function verifyAndDecode($token)
    {
        $jwks = $this->getJWKS();

        try {
            $decoded = JWT::decode($token, JWK::parseKeySet($jwks));

            // Verify issuer
            if ($decoded->iss !== config('sso.auth_server_url')) {
                throw new \Exception('Invalid token issuer');
            }

            // Verify audience
            if ($decoded->aud !== config('sso.client_id')) {
                throw new \Exception('Invalid token audience');
            }

            return (array) $decoded;

        } catch (\Exception $e) {
            throw new \Exception('Token verification failed: ' . $e->getMessage());
        }
    }

    /**
     * Get JWKS from auth server (with caching)
     */
    protected function getJWKS()
    {
        $cacheKey = 'sso_jwks';
        $cacheTTL = config('sso.jwks_cache_ttl', 3600);

        return Cache::remember($cacheKey, $cacheTTL, function () {
            $jwksUrl = config('sso.auth_server_url') . '/.well-known/jwks.json';
            $response = Http::get($jwksUrl);

            if (!$response->successful()) {
                throw new \Exception('Failed to fetch JWKS');
            }

            return $response->json();
        });
    }
}