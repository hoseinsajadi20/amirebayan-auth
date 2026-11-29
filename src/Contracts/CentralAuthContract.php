<?php

namespace AmirBayan\Auth\Contracts;

use AmirBayan\Auth\Models\CentralUser;

interface CentralAuthContract
{
    public function user(string $token): CentralUser;
}
