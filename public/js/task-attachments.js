import {fetchJson} from './http.js';

const panel = document.getElementById('task-attachments');
const list = document.getElementById('attachment-list');
const message = document.getElementById('attachment-message');
const uploadForm = document.getElementById('attachment-upload-form');
const attachmentTaskId = document.getElementById('attachment-task-id');
const fileInput = document.getElementById('attachment-file');
const uploadButton = uploadForm?.querySelector('button[type="submit"]');
const attachmentTemplate = document.getElementById('attachment-item-template');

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
        const result = await fetchJson(url);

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

function renderAttachments(attachments) {
    list.replaceChildren();

    message.textContent = attachments.length === 0
        ? 'Zatiaľ žiadne prílohy.'
        : '';

    attachments.forEach(attachment => {
        const item = attachmentTemplate.content
            .firstElementChild.cloneNode(true);

        const link = item.querySelector('a');

        link.href = attachment.download_url;
        link.textContent = attachment.original_name;

        item.querySelector('.attachment-size').textContent =
            `${Math.ceil(attachment.size_bytes / 1024)} KiB`;

        const form = item.querySelector('form');

        if (form) {
            form.elements.namedItem('id').value = attachment.id;

            const button = form.querySelector('button');

            button.dataset.confirm =
                `Naozaj chceš odstrániť prílohu „${attachment.original_name}“?`;
        }

        list.append(item);
    });
}

list.addEventListener('submit', async (event) => {
    event.preventDefault();

    const form = event.target;
    const button = form.querySelector('button[type="submit"]');

    if (!activeTaskId || button.disabled) {
        return;
    }

    const taskId = activeTaskId;
    const formData = new FormData(form);

    button.disabled = true;

    try {
        const result = await fetchJson(form.action, {
            method: 'POST',
            body: formData
        });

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

    const allowedExtensions = ['.pdf', '.png', '.jpg', '.jpeg'];
    const fileName = file.name.toLowerCase();

    if (!allowedExtensions.some(extension => fileName.endsWith(extension))) {
        message.textContent = 'Nepodporovaný typ súboru.';
        return;
    }

    const taskId = activeTaskId;
    const formData = new FormData(uploadForm);

    uploadButton.disabled = true;
    fileInput.disabled = true;
    message.textContent = 'Nahrávam prílohu...';

    try {
        await fetchJson(uploadForm.action, {
            method: 'POST',
            body: formData
        });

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