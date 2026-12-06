<?php

/** @var \Framework\Support\View $view */

/** @var \Framework\Support\LinkGenerator $link */
/** @var string $name */
/** @var string $email */
/** @var string|null $message */
/** @var string $csrfToken */

$view->setLayout('auth');
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">

        <h2 class="mb-4">Vytvoriť účet</h2>

        <?php
        if ($message !== null): ?>
            <div class="alert alert-danger">
                <?= e($message) ?>
            </div>
        <?php
        endif; ?>

        <form method="post" action="<?= e($link->url('auth.register')) ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="name" class="form-label">Meno</label>
                <input type="text"
                       id="name"
                       name="name"
                       class="form-control"
                       maxlength="100"
                       value="<?= e($name) ?>"
                       autocomplete="name"
                       required>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input type="email"
                       id="email"
                       name="email"
                       class="form-control"
                       maxlength="255"
                       value="<?= e($email) ?>"
                       autocomplete="email"
                       required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Heslo</label>
                <input type="password"
                       id="password"
                       name="password"
                       class="form-control"
                       minlength="12"
                       autocomplete="new-password"
                       required>
            </div>

            <div class="mb-3">
                <label for="password_confirm" class="form-label">
                    Potvrdenie hesla
                </label>
                <input type="password"
                       id="password_confirm"
                       name="password_confirm"
                       class="form-control"
                       minlength="12"
                       autocomplete="new-password"
                       required>
            </div>

            <button type="submit" class="btn btn-dark w-100">
                Registrovať sa
            </button>
        </form>

        <p class="mt-3 text-center">
            Už máš účet?
            <a href="<?= e($link->url('auth.login')) ?>">
                Prihlásiť sa
            </a>
        </p>

    </div>
</div>
