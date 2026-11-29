<?php

namespace AmirBayan\Auth\Facades;

use Illuminate\Support\Facades\Facade;

class AmirAuth extends Facade
{
    protected static function getFacadeAccessor(): string { return 'amir-auth.guard'; }
}
