<?php

namespace App\Domain\User\_UserAuth\Actions\Login;

use App\Domain\User\_UserAuth\Models\UserAuth;

final readonly class LoginOutput
{
    public function __construct(
        public UserAuth $user,
        public string $token,
    ) {}
}
