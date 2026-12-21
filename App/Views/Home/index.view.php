<?php
/** @var \Framework\Support\LinkGenerator $link */

/** @var \Framework\Support\View $view */
/** @var int $activeTasks */
/** @var int $inProgressTasks */
/** @var int $completedTasks */
/** @var array $projectItems */
/** @var int $completedProjects */

$statCards = [
        [
                'title' => 'Moje aktívne úlohy',
                'value' => $activeTasks,
                'icon' => 'assets/icons/list-todo.svg'
        ],
        [
                'title' => 'Moje rozpracované úlohy',
                'value' => $inProgressTasks,
                'icon' => 'assets/icons/clock-3.svg'
        ],
        [
                'title' => 'Moje dokončené úlohy',
                'value' => $completedTasks,
                'icon' => 'assets/icons/check-check.svg'
        ],
        [
                'title' => 'Dokončené projekty',
                'value' => $completedProjects,
                'icon' => 'assets/icons/folder-check.svg'
        ]
];
?>
<h2>Dashboard</h2>

<section class="dashboard-stats" aria-label="Moje štatistiky">
    <?php
    foreach ($statCards as $stat): ?>
        <?php
        require __DIR__ . '/_stat-card.php'; ?>
    <?php
    endforeach; ?>
</section>


<section class="dashboard-projects">
    <h3>Moje projekty</h3>

    <?php
    if (empty($projectItems)): ?>
        <p>Zatiaľ nemáš žiadne projekty.</p>
    <?php
    else: ?>

        <div class="projects-grid">

            <?php
            foreach ($projectItems as $item): ?>
                <?php
                $project = $item['project'];
                $total = $item['total'];
                $completed = $item['completed'];
                $progress = $item['progress'];
                ?>

                <?php
                require __DIR__ . '/_summary-card.php'; ?>

            <?php
            endforeach; ?>

        </div>

    <?php
    endif; ?>
</section>
