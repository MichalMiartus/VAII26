<?php

/** @var \App\Models\Task $task */

/** @var \Framework\Support\LinkGenerator $link */
/** @var bool $canEditTasks */
/** @var array $priorities */
$description = trim($task->getDescription() ?? '');
$dueDate = $task->getDueDate() ?? '';
?>

<article class="task-card"
         data-task-id="<?= (int)$task->getId() ?>"
         data-priority="<?= e($task->getPriority()) ?>"
         data-due-date="<?= e($task->getDueDate()) ?>"
         data-status="<?= e($task->getStatus()) ?>"
         role="button"
         tabindex="0"
         aria-label="<?= $canEditTasks ? 'Upraviť' : 'Zobraziť' ?>
             úlohu <?= e($task->getTitle() ?? '') ?>">


    <div class="kanban-task-heading">
        <h4 class="kanban-task-title">
            <?= e($task->getTitle() ?? '') ?>
        </h4>
    </div>

    <p class="kanban-task-description"
            <?= $description === '' ? 'hidden' : '' ?>>
        <?= e($description) ?>
    </p>

    <div class="kanban-task-bottom">

        <span class="task-priority priority-<?= e($task->getPriority()) ?>">
            <?= e($priorities[$task->getPriority()] ?? 'Neznáma priorita') ?>
        </span>

        <time class="kanban-task-due"
                <?= $dueDate === '' ? 'hidden' : 'datetime="' . e($dueDate) . '"' ?>>

            <img src="<?= $link->asset('assets/icons/calendar-days.svg') ?>"
                 alt="" width="15" height="15">

            <span class="kanban-task-due-text">
                <?= $dueDate !== ''
                        ? e(date('j. n. Y', strtotime($dueDate)))
                        : '' ?>
            </span>

        </time>

    </div>

</article>
