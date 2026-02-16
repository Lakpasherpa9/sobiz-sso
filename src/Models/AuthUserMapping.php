<?php

namespace Sobiz\LaravelSSO\Models;

use Illuminate\Database\Eloquent\Model;

class AuthUserMapping extends Model
{
    protected $fillable = [
        'local_user_id',
        'global_auth_id',
        'email',
        'migrated_at',
    ];

    protected $casts = [
        'migrated_at' => 'datetime',
    ];

    public function user()
    {
        $userModel = config('sso.user_model');
        return $this->belongsTo($userModel, 'local_user_id');
    }
}