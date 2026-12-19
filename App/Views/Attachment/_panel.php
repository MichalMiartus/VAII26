<?php

/** @var \Framework\Support\LinkGenerator $link */

/** @var bool $canEditTasks */
/** @var string $csrfToken */

?>

<section id="task-attachments"
         class="task-attachments"
         data-list-url="<?= e($link->url('attachment.index')) ?>"
         hidden>

    <h4>Prílohy</h4>

    <ul id="attachment-list"></ul>

    <template id="attachment-item-template">
        <li>
            <div class="attachment-info">
                <a></a>
                <span class="attachment-size"></span>
            </div>

            <?php
            if ($canEditTasks): ?>

                <form method="post"
                      action="<?= e($link->url('attachment.delete')) ?>">

                    <input type="hidden" name="id">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($csrfToken) ?>">

                    <button type="submit"
                            class="attachment-delete"
                            data-confirm-title="Odstrániť prílohu?"
                            data-confirm="">
                        Odstrániť
                    </button>

                </form>

            <?php
            endif; ?>
        </li>
    </template>

    <p id="attachment-message" role="status"></p>

    <?php
    if ($canEditTasks): ?>

        <form id="attachment-upload-form"
              method="post"
              enctype="multipart/form-data"
              action="<?= e($link->url('attachment.upload')) ?>">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <input type="hidden"
                   name="task_id"
                   id="attachment-task-id">

            <label for="attachment-file">Pridať prílohu</label>

            <input type="file"
                   id="attachment-file"
                   name="file"
                   accept=".pdf,.png,.jpg,.jpeg"
                   required>

            <small>PDF, PNG, JPEG – max. 2 MiB</small>

            <button type="submit">Nahrať</button>

        </form>

    <?php
    endif; ?>

</section>