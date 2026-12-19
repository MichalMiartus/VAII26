<?php

/** @var array $stat */
/** @var \Framework\Support\LinkGenerator $link */

?>

<article class="stat-card">
    <h3><?= e($stat['title']) ?></h3>

    <div class="stat-card-bottom">
        <p class="stat-value"><?= $stat['value'] ?></p>

        <img src="<?= e($link->asset($stat['icon'])) ?>"
             alt=""
             class="stat-icon">
    </div>
</article>