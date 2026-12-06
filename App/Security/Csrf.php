<?php

namespace App\Security;

use Framework\Http\Request;
use Framework\Http\Session;

class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function token(Session $session): string
    {
        $token = $session->get(self::SESSION_KEY);

        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public static function isValid(Request $request, Session $session): bool
    {
        if (!$request->isPost()) {
            return false;
        }

        $expected = $session->get(self::SESSION_KEY);
        $submitted = $request->post('csrf_token');

        return is_string($expected)
            && is_string($submitted)
            && hash_equals($expected, $submitted);
    }
}
