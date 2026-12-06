<?php

/** @var \Framework\Support\View $view */

/** @var \Framework\Support\LinkGenerator $link */
/** @var string $csrfToken */

$view->setLayout('auth');
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">

        <h2 class="mb-3">Odhlásenie</h2>

        <p>Naozaj sa chceš odhlásiť z VybavTo?</p>

        <form method="post"
              action="<?= e($link->url('auth.logout')) ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <button type="submit" class="btn btn-dark">
                Odhlásiť sa
            </button>

            <a href="<?= e($link->url('home.index')) ?>"
               class="btn btn-outline-secondary">
                Zrušiť
            </a>
        </form>

    </div>
</div>
