<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */

?>

<header>
    <button class="mobile-menu-toggle" type="button" aria-expanded="false" aria-label="Otvoriť navigáciu"
            aria-controls="mobile-sidebar">
        ☰
    </button>
    <button type="button" class="user-menu-toggle">
        <span class="avatar"></span>
        <span class="user-name">
                    <?= e($user->getName() ?? '') ?>
                </span>
        <span class="user-menu-arrow">▼</span>
    </button>
    <a href="<?= e($link->url('auth.logout')) ?>"
       class="user-logout-link">
        Odhlásiť sa
    </a>
</header>
