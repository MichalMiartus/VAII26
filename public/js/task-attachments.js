const panel = document.getElementById('task-attachments');
const list = document.getElementById('attachment-list');
const message = document.getElementById('attachment-message');
const uploadForm = document.getElementById('attachment-upload-form');
const attachmentTaskId = document.getElementById('attachment-task-id');
const fileInput = document.getElementById('attachment-file');
const uploadButton = uploadForm?.querySelector('button[type="submit"]');

let activeTaskId = null;
let loadVersion = 0;

export function openAttachments(taskId) {
    activeTaskId = taskId;

    uploadForm?.reset();

    if (attachmentTaskId) {
        attachmentTaskId.value = taskId;
    }

    panel.hidden = false;

    loadAttachments();
}

export function hideAttachments() {
    activeTaskId = null;
    loadVersion++;

    panel.hidden = true;
    list.replaceChildren();
    message.textContent = '';
}

async function loadAttachments() {
    const version = ++loadVersion;

    list.replaceChildren();
    message.textContent = 'Načítavam prílohy...';

    const url = new URL(panel.dataset.listUrl, window.location.href);
    url.searchParams.set('task_id', activeTaskId);

    try {
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();

        if (version !== loadVersion) {
            return;
        }

        renderAttachments(result.attachments);

    } catch (error) {
        if (version !== loadVersion) {
            return;
        }

        console.error(error);
        message.textContent = 'Prílohy sa nepodarilo načítať.';
    }
}

function createDeleteForm(attachment) {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = panel.dataset.deleteUrl;

    const button = document.createElement('button');
    button.type = 'submit';
    button.className = 'attachment-delete';
    button.textContent = 'Odstrániť';

    button.dataset.confirmTitle = 'Odstrániť prílohu?';
    button.dataset.confirm =
        `Naozaj chceš odstrániť prílohu „${attachment.original_name}“?`;

    form.append(button);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (button.disabled) {
            return;
        }

        const taskId = activeTaskId;

        const formData = new FormData();
        formData.append('id', attachment.id);
        formData.append(
            'csrf_token',
            uploadForm.elements.namedItem('csrf_token').value
        );

        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error('Prílohu sa nepodarilo odstrániť.');
            }

            if (activeTaskId === taskId) {
                await loadAttachments();

                if (!result.file_removed && activeTaskId === taskId) {
                    message.textContent =
                        'Záznam bol odstránený, ale nastala chyba pri mazaní súboru.';
                }
            }

        } catch (error) {
            console.error(error);

            if (activeTaskId === taskId) {
                message.textContent = 'Prílohu sa nepodarilo odstrániť.';
            }

        } finally {
            button.disabled = false;
        }
    });

    return form;
}

function renderAttachments(attachments) {
    list.replaceChildren();

    message.textContent = attachments.length === 0
        ? 'Zatiaľ žiadne prílohy.'
        : '';

    attachments.forEach(attachment => {
        const item = document.createElement('li');
        const link = document.createElement('a');

        link.href = attachment.download_url;
        link.textContent = attachment.original_name;

        const info = document.createElement('div');
        info.className = 'attachment-info';

        const size = document.createElement('span');
        size.className = 'attachment-size';
        size.textContent = `${Math.ceil(attachment.size_bytes / 1024)} KiB`;

        info.append(link, size);
        item.append(info);
        if (uploadForm) {
            item.append(createDeleteForm(attachment));
        }
        list.append(item);
    });
}

uploadForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!activeTaskId || uploadButton.disabled) {
        return;
    }

    const file = fileInput.files[0];

    if (!file || file.size === 0 || file.size > 2 * 1024 * 1024) {
        message.textContent = 'Vyber súbor s veľkosťou do 2 MiB.';
        return;
    }

    const taskId = activeTaskId;
    const formData = new FormData(uploadForm);

    uploadButton.disabled = true;
    fileInput.disabled = true;
    message.textContent = 'Nahrávam prílohu...';

    try {
        const response = await fetch(uploadForm.action, {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json().catch(() => null);

        if (!response.ok || !result?.success) {
            throw new Error(
                result?.message ?? 'Prílohu sa nepodarilo nahrať.'
            );
        }

        if (activeTaskId === taskId) {
            fileInput.value = '';
            await loadAttachments();
        }

    } catch (error) {
        console.error(error);

        if (activeTaskId === taskId) {
            message.textContent = error.message;
        }

    } finally {
        uploadButton.disabled = false;
        fileInput.disabled = false;
    }
});