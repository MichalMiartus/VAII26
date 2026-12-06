<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

class DatabaseAuthenticator extends SessionAuthenticator
{
    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $email = mb_strtolower(trim($username));

        if ($email === '' || $password === '') {
            return null;
        }

        $users = User::getAll('email = ?', [$email], null, 1);
        $user = $users[0] ?? null;

        if ($user === null ||
            !password_verify($password, $user->getPasswordHash() ?? '')) {
            return null;
        }

        if ($user->getId() === null) {
            return null;
        }

        return new UserIdentity(
            $user->getId(),
            $user->getName() ?? ''
        );
    }

    public function login(string $username, string $password): bool
    {
        if (!parent::login($username, $password)) {
            return false;
        }

        session_regenerate_id(true);

        return true;
    }
}
