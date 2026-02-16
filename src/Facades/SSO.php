<?php

namespace Sobiz\LaravelSSO\Facades;

use Illuminate\Support\Facades\Facade;

class SSO extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor()
    {
        return 'sso';
    }
}
