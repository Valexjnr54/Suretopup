<?php

namespace App\Guards;

use Tymon\JWTAuth\JWTGuard;
use Illuminate\Contracts\Auth\UserProvider;
use Tymon\JWTAuth\JWT;

class AdminGuard extends JWTGuard
{
    public function __construct(JWT $jwt, UserProvider $provider)
    {
        parent::__construct($jwt, $provider);
    }

    public function user()
    {
        if ($this->user !== null) {
            return $this->user;
        }

        if ($this->jwt->setRequest($this->request)->getToken() &&
            ($payload = $this->jwt->check(true)) &&
            $this->validateSubject()
        ) {
            $user = $this->provider->retrieveById($payload['sub']);
            
            // Check if user is admin
            if ($user && $user->is_admin) {
                return $this->user = $user;
            }
        }

        return null;
    }
}