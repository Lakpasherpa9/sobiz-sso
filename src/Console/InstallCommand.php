<?php

namespace Sobiz\LaravelSSO\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sso:install
                            {--force : Overwrite existing files}
                            {--no-migrate : Skip running migrations}';

    /**
     * The console command description.
     */
    protected $description = 'Install Sobiz SSO package';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Installing Sobiz SSO Package...');
        $this->newLine();

        // Publish config
        $this->publishConfig();

        // Publish migrations
        $this->publishMigrations();

        // Publish views
        $this->publishViews();

        // Update .env
        $this->updateEnvFile();

        // Run migrations
        if (!$this->option('no-migrate')) {
            $this->runMigrations();
        }

        // Show next steps
        $this->showNextSteps();

        $this->newLine();
        $this->info('✅ SSO Package installed successfully!');
    }

    /**
     * Publish configuration file
     */
    protected function publishConfig()
    {
        $this->info('Publishing configuration...');

        $this->call('vendor:publish', [
            '--tag' => 'sso-config',
            '--force' => $this->option('force'),
        ]);
    }

    /**
     * Publish migrations
     */
    protected function publishMigrations()
    {
        $this->info('Publishing migrations...');

        $this->call('vendor:publish', [
            '--tag' => 'sso-migrations',
            '--force' => $this->option('force'),
        ]);
    }

    /**
     * Publish views
     */
    protected function publishViews()
    {
        $this->info('Publishing views...');

        $this->call('vendor:publish', [
            '--tag' => 'sso-views',
            '--force' => $this->option('force'),
        ]);
    }

    /**
     * Update .env file with SSO variables
     */
    protected function updateEnvFile()
    {
        $this->info('Updating .env file...');

        $envPath = base_path('.env');
        $envExamplePath = base_path('.env.example');

        $envVars = [
            'SSO_AUTH_SERVER_URL' => 'https://myprofile.sobiz.com',
            'SSO_CLIENT_ID' => 'your-client-id-here',
            'SSO_CLIENT_SECRET' => 'your-client-secret-here',
            'SSO_REDIRECT_URI' => env('APP_URL').'/auth/sso/callback',
            'SSO_ENABLE_LOCAL_LOGIN' => 'true',
            'SSO_SESSION_DOMAIN' => 'localhost', // Added to help with localhost port mismatch
        ];

        foreach ($envVars as $key => $value) {
            if (!env($key)) {
                $line = "{$key}={$value}";
                
                // Add to .env
                if (File::exists($envPath)) {
                    File::append($envPath, PHP_EOL.$line);
                }

                // Add to .env.example
                if (File::exists($envExamplePath)) {
                    File::append($envExamplePath, PHP_EOL.$line);
                }
            }
        }

        $this->comment('Added SSO environment variables to .env');
    }

    /**
     * Run migrations
     */
    protected function runMigrations()
    {
        $this->info('Running migrations...');

        $this->call('migrate');
    }

    /**
     * Show next steps
     */
    protected function showNextSteps()
    {
        $this->newLine();
        $this->info('📋 Next Steps:');
        $this->newLine();

        $steps = [
            '1. Register your application at MyProfile (https://myprofile.sobiz.com/admin/oauth-clients)',
            '2. Update .env with your OAuth credentials:',
            '   - SSO_CLIENT_ID',
            '   - SSO_CLIENT_SECRET',
            '3. Add SSO login button to your login page:',
            '   @include(\'sso::login-button\')',
            '4. (Optional) Protect routes with SSO middleware:',
            '   Route::middleware(\'sso.auth\')->group(function () { ... });',
            '5. Test SSO login at: '.route('sso.redirect'),
            '',
            '💡 Troubleshooting:',
            '   - If you get "Invalid state parameter", ensure your SESSION_DOMAIN is set to "localhost" in .env',
            '   - and that your APP_URL port matches your actual Laravel serving port.',
        ];

        foreach ($steps as $step) {
            $this->line("   {$step}");
        }
    }
}