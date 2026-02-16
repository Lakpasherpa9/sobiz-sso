<?php

namespace Sobiz\LaravelSSO;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Sobiz\LaravelSSO\Services\JWTVerificationService;
use Sobiz\LaravelSSO\Services\UserMappingService;

class SSOManager
{
    protected $app;

    protected $jwtService;

    protected $mappingService;

    public function __construct($app)
    {
        $this->app = $app;
        $this->jwtService = new JWTVerificationService;
        $this->mappingService = new UserMappingService;
    }

    /**
     * Get the authorization URL
     */
    public function getLoginUrl()
    {
        $state = Str::random(40);
        session(['sso_state' => $state]);

        $query = http_build_query([
            'client_id' => config('sso.client_id'),
            'redirect_uri' => config('sso.redirect_uri'),
            'response_type' => 'code',
            'scope' => implode(' ', config('sso.scopes')),
            'state' => $state,
        ]);

        return config('sso.auth_server_url').'/oauth/authorize?'.$query;
    }

    /**
     * Handle the callback from SSO server
     */
    public function handleCallback($code, $state)
    {
        if ($state !== session('sso_state')) {
            throw new \Exception('Invalid state');
        }

        // Exchange code for tokens
        $response = Http::post(config('sso.auth_server_url').'/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => config('sso.client_id'),
            'client_secret' => config('sso.client_secret'),
            'redirect_uri' => config('sso.redirect_uri'),
            'code' => $code,
        ]);

        if (! $response->successful()) {
            throw new \Exception('Failed to exchange code for tokens: '.$response->body());
        }

        $tokens = $response->json();
        $idToken = $tokens['id_token'] ?? null;

        if (! $idToken) {
            throw new \Exception('No ID token received');
        }

        // Verify and decode ID token
        $userData = $this->jwtService->verifyAndDecode($idToken);

        // Find or create local user
        return $this->mappingService->findOrCreateUser($userData);
    }
}
