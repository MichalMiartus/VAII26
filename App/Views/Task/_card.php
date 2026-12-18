<?php

/** @var \App\Models\Task $task */

/** @var \Framework\Support\LinkGenerator $link */
/** @var bool $canEditTasks */
/** @var array $priorities */

?>

<article class="task-card<?= $canEditTasks ? '' : ' task-card--readonly' ?>"
         data-task-id="<?= (int)$task->getId() ?>"
         data-priority="<?= e($task->getPriority()) ?>"
         data-due-date="<?= e($task->getDueDate()) ?>"
         data-status="<?= e($task->getStatus()) ?>"
    <?php
    if ($canEditTasks): ?>
        role="button"
        tabindex="0"
        aria-label="Upraviť úlohu <?= e($task->getTitle() ?? '') ?>"
    <?php
    endif; ?>>


    <div class="kanban-task-heading">
        <h4 class="kanban-task-title">
            <?= e($task->getTitle() ?? '') ?>
        </h4>
    </div>

    <?php
    if ($task->getDescription()): ?>
        <p class="kanban-task-description"><?= e(trim($task->getDescription())) ?></p>
    <?php
    endif; ?>

    <div class="kanban-task-bottom">

        <span class="task-priority priority-<?= e($task->getPriority()) ?>">
            <?= e($priorities[$task->getPriority()] ?? 'Neznáma priorita') ?>
        </span>

        <?php
        if ($task->getDueDate()): ?>
            <time class="kanban-task-due"
                  datetime="<?= e($task->getDueDate()) ?>">

                <img src="<?= $link->asset('assets/icons/calendar-days.svg') ?>"
                     alt="" width="15" height="15">

                <?= e(date('j. n. Y', strtotime($task->getDueDate()))) ?>
            </time>
        <?php
        endif; ?>

    </div>

</article>
