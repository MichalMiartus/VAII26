<?php

/** @var string|null $message */

/** @var string $email */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Support\View $view */
/** @var string $csrfToken */
$view->setLayout('auth');
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">

        <h2 class="mb-4">Prihlásenie</h2>

        <?php
        if ($message !== null): ?>
            <div class="alert alert-danger">
                <?= e($message) ?>
            </div>
        <?php
        endif; ?>

        <form method="post" action="<?= e($link->url('auth.login')) ?>">
            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="<?= e($email) ?>"
                        autocomplete="email"
                        required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Heslo</label>
                <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        autocomplete="current-password"
                        required>
            </div>

            <button type="submit" class="btn btn-dark w-100">
                Prihlásiť sa
            </button>
        </form>

        <p class="mt-3 text-center">
            Nemáš účet?
            <a href="<?= e($link->url('auth.register')) ?>">
                Registrovať sa
            </a>
        </p>

    </div>
</div>
