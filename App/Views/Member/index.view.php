<?php

/** @var \Framework\Support\View $view */

/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Project $project */
/** @var array $members */
/** @var string $csrfToken */
/** @var string|null $notice */

$view->setLayout('vybavto');

$roleLabels = [
        'owner' => 'Vlastník',
        'editor' => 'Editor',
        'viewer' => 'Pozorovateľ'
];
?>

<div class="members-page">

    <a href="<?= e($link->url('project.show', [
            'id' => $project->getId()
    ])) ?>">
        ← Späť na projekt
    </a>

    <h1>Členovia projektu</h1>

    <p>
        <?= e($project->getName() ?? '') ?>
        · <?= count($members) ?> členov
    </p>


    <?php
    if ($notice !== null): ?>
        <p class="member-notice" role="status">
            <?= e($notice) ?>
        </p>
    <?php
    endif; ?>

    <form class="member-add-form"
          method="post"
          action="<?= e($link->url('member.add')) ?>">

        <input type="hidden"
               name="csrf_token"
               value="<?= e($csrfToken) ?>">

        <input type="hidden"
               name="project_id"
               value="<?= (int)$project->getId() ?>">

        <h2>Pridať člena</h2>

        <div class="member-add-fields">

            <div>
                <label for="member-email">E-mail používateľa</label>
                <input type="email"
                       id="member-email"
                       name="email"
                       placeholder="napr. peter@example.com"
                       required>
            </div>

            <div>
                <label for="member-role">Rola</label>

                <select id="member-role" name="role" required>
                    <option value="editor">Editor</option>
                    <option value="viewer">Pozorovateľ</option>
                </select>
            </div>

            <button type="submit">Pridať člena</button>

        </div>
    </form>


    <div class="members-list">

        <?php
        foreach ($members as $member): ?>

            <div class="member-item">

                <div class="member-details">
                    <strong>
                        <?= e($member['name']) ?>
                    </strong>

                    <span>
                        <?= e($member['email']) ?>
                    </span>
                </div>


                <?php
                if ($member['role'] === 'owner'): ?>

                    <span class="member-role">
        Vlastník
    </span>

                <?php
                else: ?>

                    <form class="member-role-form"
                          method="post"
                          action="<?= e($link->url('member.changeRole')) ?>">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrfToken) ?>">

                        <input type="hidden"
                               name="project_id"
                               value="<?= (int)$project->getId() ?>">

                        <input type="hidden"
                               name="user_id"
                               value="<?= (int)$member['user_id'] ?>">

                        <select name="role"
                                aria-label="Rola používateľa <?= e($member['name']) ?>">

                            <option value="editor"
                                    <?= $member['role'] === 'editor' ? 'selected' : '' ?>>
                                Editor
                            </option>

                            <option value="viewer"
                                    <?= $member['role'] === 'viewer' ? 'selected' : '' ?>>
                                Pozorovateľ
                            </option>

                        </select>

                        <button type="submit">
                            Uložiť
                        </button>

                    </form>


                    <form class="member-remove-form"
                          method="post"
                          action="<?= e($link->url('member.remove')) ?>">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrfToken) ?>">

                        <input type="hidden"
                               name="project_id"
                               value="<?= (int)$project->getId() ?>">

                        <input type="hidden"
                               name="user_id"
                               value="<?= (int)$member['user_id'] ?>">

                        <button type="submit"
                                class="member-remove-button"
                                data-confirm-title="Odstrániť člena?"
                                data-confirm="Naozaj chceš odstrániť tohto člena z projektu?">
                            Odstrániť
                        </button>

                    </form>


                <?php
                endif; ?>


            </div>

        <?php
        endforeach; ?>

    </div>

</div>
