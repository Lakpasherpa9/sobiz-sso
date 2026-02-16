<?php

namespace Sobiz\LaravelSSO\Console;

use Illuminate\Console\Command;

class ConfigCommand extends Command
{
    protected $signature = 'sso:config';
    protected $description = 'Display SSO configuration';

    public function handle()
    {
        $this->info('Current SSO Configuration:');
        $this->newLine();

        $config = [
            'Auth Server URL' => config('sso.auth_server_url'),
            'Client ID' => config('sso.client_id') ?: '⚠️  NOT SET',
            'Client Secret' => config('sso.client_secret') ? '✓ Set' : '⚠️  NOT SET',
            'Redirect URI' => config('sso.redirect_uri'),
            'Scopes' => implode(', ', config('sso.scopes')),
            'Local Login Enabled' => config('sso.enable_local_login') ? 'Yes' : 'No',
            'User Model' => config('sso.user_model'),
        ];

        foreach ($config as $key => $value) {
            $this->line("  <comment>{$key}:</comment> {$value}");
        }

        $this->newLine();

        if (!config('sso.client_id') || !config('sso.client_secret')) {
            $this->warn('⚠️  SSO credentials not configured!');
            $this->info('Update your .env file with SSO_CLIENT_ID and SSO_CLIENT_SECRET');
        } else {
            $this->info('✓ SSO is properly configured');
        }
    }
}