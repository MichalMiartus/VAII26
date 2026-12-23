<?php

/** @var \Framework\Support\LinkGenerator $link */

/** @var array $columns */
/** @var array $assignableMembers */
/** @var bool $canEditTasks */
/** @var \App\Models\Project $project */
/** @var string $csrfToken */
$disabled = $canEditTasks ? '' : 'disabled';
?>

<dialog id="task-preview"
        class="modal task-preview-modal"
        aria-labelledby="task-edit-heading"
        data-can-edit="<?= $canEditTasks ? '1' : '0' ?>">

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
                   required
                    <?= $disabled ?>>
        </div>

        <div class="task-preview-section">
            <label for="task-edit-description"
                   class="task-preview-label">Popis</label>

            <textarea id="task-edit-description"
                      name="description"
                      rows="3"
                      maxlength="10000"
                      <?= $disabled ?>
            ></textarea>
        </div>

        <div class="task-preview-details task-edit-details">

            <div class="task-preview-field">
                <label for="task-edit-priority"
                       class="task-preview-label">Priorita</label>

                <select id="task-edit-priority" name="priority" <?= $disabled ?>>
                    <option value="low">Nízka</option>
                    <option value="medium" selected>Stredná</option>
                    <option value="high">Vysoká</option>
                </select>
            </div>

            <div class="task-preview-field">
                <label for="task-edit-status"
                       class="task-preview-label">Stav</label>

                <select id="task-edit-status"
                        name="status"
                        <?= $disabled ?>>

                    <?php
                    foreach ($columns as $status => $label): ?>

                        <option value="<?= e($status) ?>"
                                <?= $status === 'todo' ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>

                    <?php
                    endforeach; ?>

                </select>
            </div>

            <div class="task-preview-field task-edit-due">
                <label for="task-edit-due-date"
                       class="task-preview-label">Termín dokončenia</label>

                <input type="date"
                       id="task-edit-due-date"
                       name="due_date" <?= $disabled ?>>
            </div>

        </div>

        <div class="task-preview-section">
            <label for="task-edit-assignee"
                   class="task-preview-label">
                Priradené používateľovi
            </label>

            <select id="task-edit-assignee"
                    name="assigned_member_id"
                    <?= $disabled ?>>

                <option value="">Nepriradené</option>

                <?php foreach ($assignableMembers as $memberId => $name): ?>

                    <option value="<?= (int)$memberId ?>">
                        <?= e($name) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

    </form>

    <?php
    require __DIR__ . '/../Attachment/_panel.php'; ?>

    <div class="task-edit-actions">
        <button type="button" id="task-edit-cancel">
            <?= $canEditTasks ? 'Zrušiť' : 'Zavrieť' ?>
        </button>

        <?php
        if ($canEditTasks): ?>

            <button type="submit"
                    id="task-edit-save"
                    form="task-edit-form">
                Uložiť zmeny
            </button>

            <button type="submit"
                    id="task-delete"
                    form="task-edit-form"
                    formaction="<?= e($link->url('task.delete')) ?>"
                    formnovalidate
                    data-confirm-title="Odstrániť úlohu?"
                    data-confirm="Naozaj chceš odstrániť túto úlohu? Túto akciu nemožno vrátiť späť.">
                Odstrániť úlohu
            </button>

        <?php
        endif; ?>
    </div>

</dialog>