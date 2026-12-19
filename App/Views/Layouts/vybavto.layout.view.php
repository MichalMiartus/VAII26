<?php
/** @var \Framework\Support\LinkGenerator $link */

/** @var \Framework\Auth\AppUser $user */
/** @var string $contentHTML */

$currentController = strtolower($_GET['c'] ?? 'home');
$currentAction = strtolower($_GET['a'] ?? 'index');
$sidebarProjects = \App\Support\LayoutContext::getSidebarProjects();
$pageStyles = match ("$currentController.$currentAction") {
    'home.index' => ['pages/dashboard.css'],
    'project.index' => ['pages/projects.css'],
    'project.show' => ['pages/kanban.css'],
    'project.add', 'project.edit' => ['components/forms.css'],
    'member.index' => ['pages/members.css'],
    default => [],
};

?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet"
          href="<?= $link->asset('css/style.css') ?>">
    <?php
    foreach ($pageStyles as $stylesheet): ?>
        <link rel="stylesheet"
              href="<?= $link->asset('css/' . $stylesheet) ?>">
    <?php
    endforeach; ?>

    <script src="<?= $link->asset('js/script.js') ?>" defer></script>
    <script type="module" src="<?= $link->asset('js/confirm-dialog.js') ?>"></script>
    <title><?= \App\Configuration::APP_NAME ?></title>
</head>
<body>
<div class="app-container">

    <?php
    require __DIR__ . '/../_Shared/_sidebar.php'; ?>

    <?php
    require __DIR__ . '/../_Shared/_header.php'; ?>

    <main>
        <div class="dashboard-content">
            <?= $contentHTML ?>
        </div>
    </main>
</div>

<?php
require __DIR__ . '/../_Shared/_confirm-dialog.php'; ?>

</body>
</html>