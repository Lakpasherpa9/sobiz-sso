<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SSO Authentication Server URL
    |--------------------------------------------------------------------------
    |
    | The base URL of your central authentication server (MyProfile).
    | Example: https://myprofile.sobiz.com
    |
    */
    'auth_server_url' => env('SSO_AUTH_SERVER_URL', 'https://myprofile.sobiz.com'),

    /*
    |--------------------------------------------------------------------------
    | OAuth Client Credentials
    |--------------------------------------------------------------------------
    |
    | Your application's OAuth client credentials registered with MyProfile.
    | Get these from your MyProfile admin panel.
    |
    */
    'client_id' => env('SSO_CLIENT_ID'),
    'client_secret' => env('SSO_CLIENT_SECRET'),
    'redirect_uri' => env('SSO_REDIRECT_URI', env('APP_URL').'/auth/sso/callback'),

    /*
    |--------------------------------------------------------------------------
    | OAuth Scopes
    |--------------------------------------------------------------------------
    |
    | The scopes your application needs from the SSO provider.
    |
    */
    'scopes' => ['openid', 'profile', 'email'],

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model that represents users in your application.
    |
    */
    'user_model' => env('SSO_USER_MODEL', 'App\\Models\\User'),

    /*
    |--------------------------------------------------------------------------
    | User Mapping Model
    |--------------------------------------------------------------------------
    |
    | The model that maps local users to global SSO users.
    |
    */
    'mapping_model' => Sobiz\LaravelSSO\Models\AuthUserMapping::class,

    /*
    |--------------------------------------------------------------------------
    | Auto-Sync User Data
    |--------------------------------------------------------------------------
    |
    | Whether to automatically update local user data from SSO on each login.
    |
    */
    'auto_sync_user' => env('SSO_AUTO_SYNC_USER', true),

    /*
    |--------------------------------------------------------------------------
    | Login Route
    |--------------------------------------------------------------------------
    |
    | The route name to redirect to after successful SSO login.
    |
    */
    'login_redirect' => env('SSO_LOGIN_REDIRECT', '/dashboard'),

    /*
    |--------------------------------------------------------------------------
    | Logout Route
    |--------------------------------------------------------------------------
    |
    | The route to redirect to after logout.
    |
    */
    'logout_redirect' => env('SSO_LOGOUT_REDIRECT', '/'),

    /*
    |--------------------------------------------------------------------------
    | Enable Local Login Fallback
    |--------------------------------------------------------------------------
    |
    | During migration, you can keep local login enabled.
    | Set to false after full SSO migration.
    |
    */
    'enable_local_login' => env('SSO_ENABLE_LOCAL_LOGIN', true),

    /*
    |--------------------------------------------------------------------------
    | JWKS Cache TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | How long to cache the JWKS (public keys) from the auth server.
    |
    */
    'jwks_cache_ttl' => env('SSO_JWKS_CACHE_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | Session Domain (Troubleshooting)
    |--------------------------------------------------------------------------
    |
    | If you encounter "Invalid state parameter" or null session values during
    | login on localhost (e.g. 3001 vs 8000), try setting this to 'localhost'.
    |
    */
    'session_domain' => env('SSO_SESSION_DOMAIN', null),

    /*
    |--------------------------------------------------------------------------
    | Routes Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix for SSO routes (e.g., /auth/sso/callback).
    |
    */
    'routes_prefix' => env('SSO_ROUTES_PREFIX', 'auth/sso'),

    /*
    |--------------------------------------------------------------------------
    | Routes Middleware
    |--------------------------------------------------------------------------
    |
    | Middleware to apply to SSO routes.
    |
    */
    'routes_middleware' => ['web'],
];