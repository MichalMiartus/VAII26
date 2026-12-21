<?php

/** @var \App\Models\Project $project */

/** @var int $total */
/** @var int $completed */
/** @var int|float $progress */
/** @var \Framework\Support\LinkGenerator $link */

?>

<article class="project-card">

    <div class="project-card-header">
        <div class="project-card-info">
            <h4>
                <?= e($project->getName()) ?>
            </h4>

            <p>
                <?= $project->getType() === 'team'
                        ? 'Tímový projekt'
                        : 'Osobný projekt' ?>
            </p>
        </div>

        <span class="project-status">
                            <?= $total === 0
                                    ? 'Bez úloh'
                                    : ($completed === $total
                                            ? 'Dokončený'
                                            : 'Aktívny') ?>
                        </span>
    </div>

    <div class="project-progress">
        <div class="project-progress-header">
                            <span>
                                <?= $completed ?> z <?= $total ?>
                                úloh dokončených
                            </span>

            <span><?= $progress ?> %</span>
        </div>

        <progress
                value="<?= $completed ?>"
                max="<?= max(1, $total) ?>"
                aria-label="Dokončenie projektu <?= e($project->getName()) ?>">
            <?= $progress ?> %
        </progress>
    </div>

    <a href="<?= $link->url('project.show', [
            'id' => $project->getId()
    ]) ?>" class="project-card-link">
        Otvoriť projekt
    </a>

</article>

