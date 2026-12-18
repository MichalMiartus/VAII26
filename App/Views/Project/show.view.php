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
                    <button type="button"
                            id="task-create"
                            class="tasks-add-button">
                        + Nová úloha
                    </button>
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
                                <?php
                                require __DIR__ . '/../Task/_card.php' ?>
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
    <?php
    require __DIR__ . '/../Task/_modal.php' ?>
<?php
endif; ?>

    <script src="<?= $link->asset('js/kanban-filters.js') ?>" defer></script>

<?php
if ($canEditTasks): ?>
    <script src="<?= $link->asset('js/task-preview.js') ?>" defer></script>
<?php
endif; ?>