<?php

/** @var \App\Models\Task $task */

/** @var \Framework\Support\LinkGenerator $link */
/** @var array $assignableMembers */
/** @var bool $canEditTasks */
/** @var array $priorities */
$description = trim($task->getDescription() ?? '');
$dueDate = $task->getDueDate() ?? '';
$assigneeName = $assignableMembers[$task->getAssignedMemberId() ?? 0] ?? '';
?>

<article class="task-card"
         data-task-id="<?= (int)$task->getId() ?>"
         data-priority="<?= e($task->getPriority()) ?>"
         data-due-date="<?= e($dueDate) ?>"
         data-status="<?= e($task->getStatus()) ?>"
         data-assigned-member-id="<?= $task->getAssignedMemberId() ?? '' ?>"
         role="button"
         tabindex="0"
         aria-label="<?= $canEditTasks ? 'Upraviť' : 'Zobraziť' ?>
             úlohu <?= e($task->getTitle()) ?>">


    <div class="kanban-task-heading">
        <h4 class="kanban-task-title">
            <?= e($task->getTitle()) ?>
        </h4>
    </div>

    <p class="kanban-task-description" <?= $description === '' ? 'hidden' : '' ?>><?= e($description) ?></p>

    <p class="kanban-task-assignee" <?= $assigneeName === '' ? 'hidden' : '' ?>>
        Priradené: <span><?= e($assigneeName) ?></span>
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
