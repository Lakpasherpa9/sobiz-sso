<?php

namespace Sobiz\LaravelSSO\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class UninstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sso:uninstall
                            {--force : Force uninstallation without confirmation}
                            {--keep-migrations : Keep the migration files}';

    /**
     * The console command description.
     */
    protected $description = 'Uninstall Sobiz SSO package resources';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!$this->option('force') && !$this->confirm('Are you sure you want to uninstall Sobiz SSO package resources? This will delete config, views and environment variables.', false)) {
            $this->info('Uninstallation cancelled.');
            return 0;
        }

        $this->info('Uninstalling Sobiz SSO Package Resources...');
        $this->newLine();

        // 1. Remove Config
        $this->removeConfig();

        // 2. Remove Views
        $this->removeViews();

        // 3. Remove Migrations (Optional)
        if (!$this->option('keep-migrations')) {
            $this->removeMigrations();
        }

        // 4. Cleanup .env
        $this->cleanupEnvFile();

        $this->newLine();
        $this->info('✅ SSO Package resources uninstalled successfully!');
        $this->comment('Note: The package itself is still in your composer.json. Run "composer remove sobiz/laravel-sso" to completely remove it.');
        
        return 0;
    }

    /**
     * Remove published configuration file
     */
    protected function removeConfig()
    {
        $configPath = config_path('sso.php');

        if (File::exists($configPath)) {
            $this->info('Removing configuration file...');
            File::delete($configPath);
        }
    }

    /**
     * Remove published views
     */
    protected function removeViews()
    {
        $viewsPath = resource_path('views/vendor/sso');

        if (File::isDirectory($viewsPath)) {
            $this->info('Removing views...');
            File::deleteDirectory($viewsPath);
        }
    }

    /**
     * Remove published migrations
     */
    protected function removeMigrations()
    {
        $this->info('Scanning for SSO migrations...');
        
        $migrationFiles = [
            'create_auth_user_mappings_table.php',
        ];

        $publishedMigrations = File::files(database_path('migrations'));
        
        $removedCount = 0;
        foreach ($publishedMigrations as $file) {
            foreach ($migrationFiles as $ssoMigration) {
                if (str_contains($file->getFilename(), $ssoMigration)) {
                    $this->info("Removing migration: {$file->getFilename()}");
                    File::delete($file->getRealPath());
                    $removedCount++;
                }
            }
        }

        if ($removedCount > 0) {
            $this->comment("Removed {$removedCount} migration file(s).");
            $this->warn('Remember to manually rollback migrations if you have already run them!');
        }
    }

    /**
     * Remove SSO variables from .env and .env.example
     */
    protected function cleanupEnvFile()
    {
        $this->info('Cleaning up .env files...');

        $envPath = base_path('.env');
        $envExamplePath = base_path('.env.example');

        $keysToRemove = [
            'SSO_AUTH_SERVER_URL',
            'SSO_CLIENT_ID',
            'SSO_CLIENT_SECRET',
            'SSO_REDIRECT_URI',
            'SSO_ENABLE_LOCAL_LOGIN',
            'SSO_SESSION_DOMAIN',
        ];

        $this->removeKeysFromFile($envPath, $keysToRemove);
        $this->removeKeysFromFile($envExamplePath, $keysToRemove);
    }

    /**
     * Helper to remove specific keys from a file
     */
    protected function removeKeysFromFile($path, array $keys)
    {
        if (!File::exists($path)) {
            return;
        }

        $content = File::get($path);
        $lines = explode(PHP_EOL, $content);
        $newLines = [];

        foreach ($lines as $line) {
            $shouldKeep = true;
            foreach ($keys as $key) {
                if (str_starts_with(trim($line), $key . '=')) {
                    $shouldKeep = false;
                    break;
                }
            }
            if ($shouldKeep) {
                $newLines[] = $line;
            }
        }

        File::put($path, implode(PHP_EOL, $newLines));
    }
}
