<?php

namespace Sobiz\LaravelSSO\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Sobiz\LaravelSSO\Services\JWTVerificationService;
use Sobiz\LaravelSSO\Services\UserMappingService;

class SSOController extends Controller
{
    protected $jwtService;
    protected $userMappingService;

    public function __construct(
        JWTVerificationService $jwtService,
        UserMappingService $userMappingService
    ) {
        $this->jwtService = $jwtService;
        $this->userMappingService = $userMappingService;
    }

    /**
     * Redirect to SSO provider
     */
    public function redirect(Request $request)
    {
        // Validate configuration
        $clientId = config('sso.client_id');
        $authServerUrl = config('sso.auth_server_url');

        if (!$clientId || !$authServerUrl) {
            Log::error('SSO configuration missing', [
                'client_id' => $clientId,
                'auth_server_url' => $authServerUrl,
            ]);
            
            return redirect('/login')->withErrors([
                'error' => 'SSO is not properly configured. Please contact administrator.'
            ]);
        }

        // Store intended URL
        $intendedUrl = $request->query('return_to', config('sso.login_redirect', '/dashboard'));
        session(['auth.intended' => $intendedUrl]);

        // Generate state token
        $state = Str::random(40);
        session(['oauth_state' => $state]);

        Log::info('SSO redirect initiated', [
            'intended_url' => $intendedUrl,
            'state' => $state,
        ]);

        // Build authorization URL
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => config('sso.redirect_uri'),
            'response_type' => 'code',
            'scope' => implode(' ', config('sso.scopes', ['openid', 'profile', 'email'])),
            'state' => $state,
        ];

        $authUrl = $authServerUrl . '/oauth/authorize?' . http_build_query($params);

        Log::info('Redirecting to OAuth provider', [
            'url' => $authUrl,
            'params' => $params,
        ]);

        return redirect($authUrl);
    }

    /**
     * Handle OAuth callback
     */
    public function callback(Request $request)
    {
        Log::info('SSO callback received', $request->all());

        // Verify state
        $state = $request->query('state');
        $sessionState = session('oauth_state');

        if (!$state || $state !== $sessionState) {
            Log::warning('Invalid OAuth state', [
                'received' => $state,
                'expected' => $sessionState,
                'suggestion' => 'If expected is null, check if session is lost due to Port mismatch (e.g., 3001 vs 8000). Set SESSION_DOMAIN=localhost in .env'
            ]);

            $errorMessage = $sessionState === null 
                ? 'Session lost during redirect. Ensure your ports match and SESSION_DOMAIN is set.'
                : 'Invalid state parameter. Please try again.';

            return redirect('/login')->withErrors([
                'error' => $errorMessage
            ]);
        }

        session()->forget('oauth_state');

        // Get authorization code
        $code = $request->query('code');
        if (!$code) {
            Log::error('No authorization code received');
            return redirect('/login')->withErrors([
                'error' => 'Authorization failed. No code received.'
            ]);
        }

        try {
            // Exchange code for tokens
            Log::info('Exchanging code for tokens');
            $tokens = $this->exchangeCodeForTokens($code);

            // Verify and decode ID token
            Log::info('Verifying ID token');
            $userData = $this->jwtService->verifyAndDecode($tokens['id_token']);

            // Find or create user
            Log::info('Finding or creating user', ['email' => $userData['email']]);
            $user = $this->userMappingService->findOrCreateUser($userData);

            // Log in
            Auth::login($user, true);
            Log::info('User logged in successfully', ['user_id' => $user->id]);

            // Redirect to intended URL
            $intendedUrl = session('auth.intended', config('sso.login_redirect', '/dashboard'));
            session()->forget('auth.intended');

            return redirect($intendedUrl)->with('success', 'Successfully logged in!');

        } catch (\Exception $e) {
            Log::error('SSO Login Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect('/login')->withErrors([
                'error' => 'Login failed: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $logoutUrl = config('sso.auth_server_url') . '/oauth/logout';
        $postLogoutRedirect = url(config('sso.logout_redirect', '/'));

        return redirect($logoutUrl . '?post_logout_redirect_uri=' . urlencode($postLogoutRedirect));
    }

    /**
     * Exchange authorization code for tokens
     */
    protected function exchangeCodeForTokens($code)
    {
        $tokenUrl = config('sso.auth_server_url') . '/oauth/token';

        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('sso.redirect_uri'),
            'client_id' => config('sso.client_id'),
            'client_secret' => config('sso.client_secret'),
        ];

        Log::info('Requesting tokens from OAuth server', [
            'url' => $tokenUrl,
            'params' => array_merge($params, ['client_secret' => '***HIDDEN***']),
        ]);

        $response = Http::asForm()->post($tokenUrl, $params);

        if (!$response->successful()) {
            Log::error('Token exchange failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \Exception('Failed to exchange code for tokens: ' . $response->body());
        }

        Log::info('Tokens received successfully');
        return $response->json();
    }
}