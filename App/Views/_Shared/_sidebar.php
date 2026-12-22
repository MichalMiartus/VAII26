<?php

/** @var \Framework\Support\LinkGenerator $link */

/** @var \App\Models\Project[] $sidebarProjects */
/** @var string $currentController */
/** @var string $currentAction */

?>

<aside id="mobile-sidebar">
    <h1>VybavTo</h1>
    <nav>
        <ul>
            <li>
                <a href="<?= $link->url('home.index') ?>"
                        <?= $currentAction === 'index' && $currentController === 'home'
                                ? 'aria-current="page"' : '' ?>>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="<?= $link->url('project.index') ?>"
                        <?= $currentController === 'project' && $currentAction === 'index'
                                ? 'aria-current="page"' : '' ?>>
                    Projekty
                </a>
            </li>
        </ul>
    </nav>
    <section>
        <a href="<?= $link->url('project.add') ?>">
            + Nový projekt
        </a>
        <h2>Moje projekty</h2>
        <ul>

            <?php
            foreach ($sidebarProjects as $sidebarProject): ?>
                <?php
                $isActiveProject =
                        $currentController === 'project'
                        && $currentAction === 'show'
                        && (int)($_GET['id'] ?? 0) === $sidebarProject->getId();
                ?>

                <li>
                    <a href="<?= $link->url('project.show', [
                            'id' => $sidebarProject->getId()
                    ]) ?>"
                            <?= $isActiveProject ? 'aria-current="page"' : '' ?>>
                        <?= e($sidebarProject->getName()) ?>
                    </a>
                </li>
            <?php
            endforeach; ?>

        </ul>
    </section>
</aside>
