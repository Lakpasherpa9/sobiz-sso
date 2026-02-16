<?php

namespace Sobiz\LaravelSSO\Services;

use Illuminate\Support\Str;

class UserMappingService
{
    /**
     * Find or create user based on SSO data
     */
    public function findOrCreateUser(array $userData)
    {
        $globalAuthId = $userData['sub'];
        $email = $userData['email'];
        $name = $userData['name'] ?? '';

        $userModel = config('sso.user_model');
        $mappingModel = config('sso.mapping_model');

        // Check existing mapping
        $mapping = $mappingModel::where('global_auth_id', $globalAuthId)->first();

        if ($mapping) {
            $user = $userModel::findOrFail($mapping->local_user_id);

            // Auto-sync user data if enabled
            if (config('sso.auto_sync_user')) {
                $user->update([
                    'name' => $name,
                    'email' => $email,
                ]);
            }

            return $user;
        }

        // Check if user exists locally
        $user = $userModel::where('email', $email)->first();

        if ($user) {
            // Create mapping (JIT migration)
            $mappingModel::create([
                'local_user_id' => $user->id,
                'global_auth_id' => $globalAuthId,
                'email' => $email,
                'migrated_at' => now(),
            ]);

            return $user;
        }

        // Create new user
        $newUser = $userModel::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt(Str::random(32)),
            'email_verified_at' => $userData['email_verified'] ?? false ? now() : null,
        ]);

        $mappingModel::create([
            'local_user_id' => $newUser->id,
            'global_auth_id' => $globalAuthId,
            'email' => $email,
            'migrated_at' => now(),
        ]);

        return $newUser;
    }
}