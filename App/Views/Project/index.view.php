<?php
/** @var \Framework\Support\View $view */

/** @var \Framework\Support\LinkGenerator $link */
/** @var array $projectItems */
/** @var string $csrfToken */
?>

<div class="projects-page">

    <div class="projects-page-header">
        <div>
            <h1>Moje projekty</h1>
            <p>Spravuj svoje projekty a ich úlohy na jednom mieste.</p>
        </div>

        <a class="projects-add-button"
           href="<?= $link->url('project.add') ?>">
            + Nový projekt
        </a>
    </div>

    <?php
    if (empty($projectItems)): ?>

        <div class="projects-empty">
            <h2>Zatiaľ nemáš žiadne projekty</h2>
            <p>Vytvor svoj prvý projekt a začni organizovať úlohy.</p>
        </div>

    <?php
    else: ?>

        <div class="projects-grid">

            <?php
            foreach ($projectItems as $item): ?>
                <?php
                $project = $item['project'];
                $projectTasks = $item['tasks'];
                $canManageProject = $item['canManageProject'];
                ?>

                <?php
                require __DIR__ . '/_card.php'; ?>

            <?php
            endforeach; ?>

        </div>

    <?php
    endif; ?>

</div>
