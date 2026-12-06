<?php

namespace App\Controllers;

use App\Configuration;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\Responses\ViewResponse;
use App\Models\User;
use Framework\Http\HttpException;
use App\Security\Csrf;

/**
 * Class AuthController
 *
 * This controller handles authentication actions such as login, logout, and redirection to the login page. It manages
 * user sessions and interactions with the authentication system.
 *
 * @package App\Controllers
 */
class AuthController extends BaseController
{
    /**
     * Redirects to the login page.
     *
     * This action serves as the default landing point for the authentication section of the application, directing
     * users to the login URL specified in the configuration.
     *
     * @return Response The response object for the redirection to the login page.
     */
    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }


    public function register(Request $request): Response
    {
        $session = $this->app->getSession();

        $csrfToken = $session->get('register_csrf');

        if (!is_string($csrfToken)) {
            $csrfToken = bin2hex(random_bytes(32));
            $session->set('register_csrf', $csrfToken);
        }

        $name = '';
        $email = '';
        $message = null;

        if ($request->isPost()) {
            $submittedToken = $request->post('csrf_token');

            if (!is_string($submittedToken) ||
                !hash_equals($csrfToken, $submittedToken)) {
                throw new HttpException(403);
            }

            $nameInput = $request->post('name');
            $emailInput = $request->post('email');
            $password = $request->post('password');
            $passwordConfirm = $request->post('password_confirm');

            $name = is_string($nameInput) ? trim($nameInput) : '';
            $email = is_string($emailInput)
                ? mb_strtolower(trim($emailInput))
                : '';

            if ($name === '' || mb_strlen($name) > 100) {
                $message = 'Meno musí mať 1 až 100 znakov.';
            } elseif (strlen($email) > 255 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = 'Zadaj platnú e-mailovú adresu.';
            } elseif (!is_string($password) ||
                strlen($password) < 12 ||
                strlen($password) > 72) {
                $message = 'Heslo musí mať 12 až 72 bajtov.';
            } elseif (!is_string($passwordConfirm) ||
                $password !== $passwordConfirm) {
                $message = 'Heslá sa nezhodujú.';
            } elseif (User::getCount('email = ?', [$email]) > 0) {
                $message = 'Používateľ s týmto e-mailom už existuje.';
            } else {
                $user = new User();
                $user->setName($name);
                $user->setEmail($email);
                $user->setPassword($password);
                $user->setCreatedAt(date('Y-m-d H:i:s'));

                $user->save();

                $session->remove('register_csrf');

                return $this->redirect($this->url('auth.login'));
            }
        }

        return $this->html(
            compact(
                'name',
                'email',
                'message',
                'csrfToken'
            )
        );
    }

    public function login(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.index'));
        }

        $message = null;
        $email = '';

        if ($request->isPost()) {
            if (!Csrf::isValid($request, $this->app->getSession())) {
                throw new HttpException(403);
            }
            $emailInput = $request->post('email');
            $password = $request->post('password');

            $email = is_string($emailInput) ? trim($emailInput) : '';

            if (is_string($password) &&
                $this->app->getAuthenticator()->login($email, $password)) {
                return $this->redirect($this->url('home.index'));
            }

            $message = 'Nesprávny e-mail alebo heslo.';
        }

        $csrfToken = Csrf::token($this->app->getSession());

        return $this->html(compact('message', 'email', 'csrfToken'));
    }

    public function logout(Request $request): Response
    {
        if ($request->isGet()) {
            if (!$this->user->isLoggedIn()) {
                return $this->redirect($this->url('auth.login'));
            }

            return $this->html([
                'csrfToken' => Csrf::token($this->app->getSession())
            ]);
        }

        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $this->app->getAuthenticator()->logout();

        return $this->redirect($this->url('auth.login'));
    }

}
