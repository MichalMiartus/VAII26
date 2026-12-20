<?php

/** @var \App\Models\Project $project */

/** @var \App\Models\Task[] $projectTasks */
/** @var bool $canManageProject */
/** @var string $csrfToken */
/** @var \Framework\Support\LinkGenerator $link */

?>

<article class="project-card"
         id="project-<?= $project->getId() ?>">

    <div class="project-card-header">
        <h2 class="projects-card-title">
            <?= e($project->getName() ?? '') ?>
        </h2>

        <span class="projects-type">
                            <?= $project->getType() === 'team'
                                    ? 'Tímový'
                                    : 'Osobný' ?>
                        </span>
    </div>

    <?php
    if ($project->getDescription()): ?>
        <p class="projects-description"><?= e($project->getDescription()) ?></p>
    <?php
    endif; ?>

    <div class="projects-tasks">
        <h3>
            Úlohy
            <span class="projects-count">
                                <?= count($projectTasks) ?>
                            </span>
        </h3>

        <?php
        if (empty($projectTasks)): ?>
            <p class="projects-no-tasks">
                Projekt zatiaľ nemá žiadne úlohy.
            </p>
        <?php
        else: ?>
            <ul class="projects-task-list">
                <?php
                foreach ($projectTasks as $task): ?>
                    <li>
                        <span class="projects-task-dot"></span>
                        <?= e($task->getTitle() ?? '') ?>
                    </li>
                <?php
                endforeach; ?>
            </ul>
        <?php
        endif; ?>
    </div>

    <?php
    if ($canManageProject): ?>

        <div class="projects-actions">
            <a class="projects-edit-button"
               href="<?= $link->url('project.edit', [
                       'id' => $project->getId()
               ]) ?>">
                Upraviť
            </a>

            <form method="post"
                  action="<?= $link->url('project.delete') ?>"
            >
                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrfToken) ?>">

                <input type="hidden"
                       name="id"
                       value="<?= $project->getId() ?>">

                <button class="projects-delete-button"
                        type="submit"
                        data-confirm-title="Odstrániť projekt?"
                        data-confirm="<?= e(
                                'Naozaj chceš odstrániť projekt „' .
                                $project->getName() .
                                '“ a všetky jeho úlohy (' .
                                count($projectTasks) .
                                ')? Túto akciu nemožno vrátiť späť.'
                        ) ?>">
                    Odstrániť
                </button>
            </form>
        </div>

    <?php
    endif; ?>

</article>

