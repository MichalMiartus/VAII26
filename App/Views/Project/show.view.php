<?php
/** @var \Framework\Support\View $view */

/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Project $project */
/** @var \App\Models\Task[] $tasks */
/** @var string $csrfToken */

$view->setLayout('vybavto');


$userId = $user->getId();
$projectId = $project->getId();

$role = \App\Auth\ProjectPermissions::getRole(
        $userId,
        $projectId
);

$canEditTasks = in_array($role, ['owner', 'editor'], true);
$canManageProject = $role === 'owner';

$roleLabels = [
        'owner' => 'Vlastník',
        'editor' => 'Editor',
        'viewer' => 'Pozorovateľ'
];


$columns = [
        'todo' => 'TO DO',
        'in_progress' => 'IN PROGRESS',
        'done' => 'DONE'
];

$priorities = [
        'low' => 'Nízka priorita',
        'medium' => 'Stredná priorita',
        'high' => 'Vysoká priorita'
];

$totalTasks = count($tasks);

$completedTasks = count(
        array_filter(
                $tasks,
                fn($task) => $task->getStatus() === 'done'
        )
);

$progress = $totalTasks > 0
        ? round($completedTasks / $totalTasks * 100)
        : 0;
?>

    <div class="project-detail">

        <div class="project-header">
            <div class="project-info">
                <h2><?= e($project->getName() ?? '') ?></h2>

                <div class="project-role">
                    Moja rola:
                    <strong><?= e($roleLabels[$role] ?? 'Neznáma') ?></strong>
                </div>

                <p>
                    <?= $project->getType() === 'team'
                            ? 'Tímový projekt'
                            : 'Osobný projekt' ?>
                </p>

                <?php
                if ($project->getDescription()): ?>
                    <p><?= e($project->getDescription()) ?></p>
                <?php
                endif; ?>


                <div class="project-summary">
                    <div class="project-summary-label">
                <span>
                    Dokončené: <?= $completedTasks ?> z <?= $totalTasks ?> úloh
                </span>

                        <strong><?= $progress ?> %</strong>
                    </div>

                    <progress
                            value="<?= $completedTasks ?>"
                            max="<?= max(1, $totalTasks) ?>"
                            aria-label="Dokončenie projektu">
                        <?= $progress ?> %
                    </progress>
                </div>

            </div>


            <div class="project-actions">

                <?php
                if ($canManageProject): ?>
                    <a class="projects-edit-button"
                       href="<?= $link->url('project.edit', [
                               'id' => $project->getId()
                       ]) ?>">
                        Upraviť projekt
                    </a>
                <?php
                endif; ?>

                <?php
                if ($canEditTasks): ?>
                    <a class="tasks-add-button"
                       href="<?= $link->url('task.add', [
                               'project_id' => $project->getId()
                       ]) ?>">
                        + Nová úloha
                    </a>
                <?php
                endif; ?>
            </div>


            <?php
            if ($canManageProject && $project->getType() === 'team'): ?>
                <a class="projects-edit-button"
                   href="<?= e($link->url('member.index', [
                           'id' => $project->getId()
                   ])) ?>">
                    Členovia projektu
                </a>
            <?php
            endif; ?>


        </div>

        <div class="project-filters project-filters--live">
            <input
                    type="search"
                    id="kanban-search"
                    placeholder="Vyhľadať úlohu"
                    aria-label="Vyhľadať úlohu"
            >

            <select id="kanban-due-date" aria-label="Filtrovať podľa termínu">
                <option value="">Všetky termíny</option>
                <option value="overdue">Po termíne</option>
                <option value="today">Dnes</option>
                <option value="next-7-days">Nasledujúcich 7 dní</option>
                <option value="no-date">Bez termínu</option>
            </select>


            <select id="kanban-priority" aria-label="Filtrovať podľa priority">
                <option value="">Všetky priority</option>
                <option value="high">Vysoká</option>
                <option value="medium">Stredná</option>
                <option value="low">Nízka</option>
            </select>

            <button type="button" id="kanban-reset">
                <img src="<?= $link->asset('assets/icons/rotate-ccw.svg') ?>"
                     alt="" width="15" height="15">
                Vymazať filtre
            </button>
        </div>


        <div class="content-placeholder">

            <div class="kanban-board"
                 id="project-kanban"
                 data-calendar-icon="<?= e($link->asset('assets/icons/calendar-days.svg')) ?>">

                <?php
                foreach ($columns as $status => $label): ?>

                    <?php
                    $columnTasks = array_filter(
                            $tasks,
                            fn($task) => $task->getStatus() === $status
                    );
                    ?>

                    <section class="kanban-column"
                             data-status="<?= e($status) ?>">

                        <h3>
                            <?= e($label) ?>

                            <span class="column-count">
                            <?= count($columnTasks) ?>
                        </span>
                        </h3>

                        <div class="task-list">

                            <?php
                            foreach ($columnTasks as $task): ?>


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


                            <?php
                            endforeach; ?>

                            <div class="kanban-empty"
                                    <?= empty($columnTasks) ? '' : 'hidden' ?>>
                                <img src="<?= $link->asset('assets/icons/list-todo.svg') ?>"
                                     alt=""
                                     width="24"
                                     height="24">

                                <span>Zatiaľ žiadne úlohy</span>
                            </div>

                            <p class="kanban-filter-empty" hidden>
                                Žiadne úlohy nezodpovedajú filtru.
                            </p>

                        </div>

                    </section>

                <?php
                endforeach; ?>

            </div>

        </div>

    </div>

<?php
if ($canEditTasks): ?>
    <dialog id="task-preview"
            class="modal task-preview-modal"
            aria-labelledby="task-edit-heading">

        <div class="modal-header">
            <h3 id="task-edit-heading">Upraviť úlohu</h3>

            <button type="button"
                    id="task-preview-close"
                    class="modal-close"
                    aria-label="Zavrieť modal">
                &times;
            </button>
        </div>

        <form id="task-edit-form"
              method="post"
              action="<?= $link->url('task.save') ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">


            <input type="hidden" id="task-edit-id" name="id">

            <input type="hidden"
                   name="project_id"
                   value="<?= (int)$project->getId() ?>">

            <div class="task-preview-section">
                <label for="task-edit-title"
                       class="task-preview-label">Názov úlohy</label>

                <input type="text"
                       id="task-edit-title"
                       name="title"
                       maxlength="255"
                       required>
            </div>

            <div class="task-preview-section">
                <label for="task-edit-description"
                       class="task-preview-label">Popis</label>

                <textarea id="task-edit-description"
                          name="description"
                          rows="3"></textarea>
            </div>

            <div class="task-preview-details task-edit-details">

                <div class="task-preview-field">
                    <label for="task-edit-priority"
                           class="task-preview-label">Priorita</label>

                    <select id="task-edit-priority" name="priority">
                        <option value="low">Nízka</option>
                        <option value="medium">Stredná</option>
                        <option value="high">Vysoká</option>
                    </select>
                </div>

                <div class="task-preview-field">
                    <label for="task-edit-status"
                           class="task-preview-label">Stav</label>

                    <select id="task-edit-status" name="status">
                        <option value="todo">TO DO</option>
                        <option value="in_progress">IN PROGRESS</option>
                        <option value="done">DONE</option>
                    </select>
                </div>

                <div class="task-preview-field task-edit-due">
                    <label for="task-edit-due-date"
                           class="task-preview-label">Termín dokončenia</label>

                    <input type="date"
                           id="task-edit-due-date"
                           name="due_date">
                </div>

            </div>

            <div class="task-edit-actions">
                <button type="button" id="task-edit-cancel">
                    Zrušiť
                </button>

                <button type="submit" id="task-edit-save">
                    Uložiť zmeny
                </button>

                <button type="submit"
                        id="task-delete"
                        formaction="<?= e($link->url('task.delete')) ?>"
                        formnovalidate
                        data-confirm-title="Odstrániť úlohu?"
                        data-confirm="Naozaj chceš odstrániť túto úlohu? Túto akciu nemožno vrátiť späť.">
                    Odstrániť úlohu
                </button>
            </div>

        </form>
    </dialog>
<?php
endif; ?>

    <script src="<?= $link->asset('js/kanban-filters.js') ?>" defer></script>

<?php
if ($canEditTasks): ?>
    <script src="<?= $link->asset('js/task-preview.js') ?>" defer></script>
<?php
endif; ?>