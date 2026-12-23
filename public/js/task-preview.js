import {
    openAttachments,
    hideAttachments
} from './task-attachments.js';

import {applyFilters} from './kanban-filters.js';

import {fetchJson} from './http.js';

const dialog = document.getElementById('task-preview');
const canEditTasks = dialog.dataset.canEdit === '1';
const closeDialogButton = document.getElementById('task-preview-close');
const cancelDialogButton = document.getElementById('task-edit-cancel');
const taskCards = document.querySelectorAll('.task-card');
const saveDialogButton = document.getElementById('task-edit-save');

const taskPreviewId = document.getElementById('task-edit-id');
const taskPreviewTitle = document.getElementById('task-edit-title');
const taskPreviewDescription = document.getElementById('task-edit-description');
const taskPreviewPriority = document.getElementById('task-edit-priority');
const taskPreviewStatus = document.getElementById('task-edit-status');
const taskPreviewDueDate = document.getElementById('task-edit-due-date');
const taskPreviewAssignee = document.getElementById('task-edit-assignee');
const taskEditForm = document.getElementById('task-edit-form');

const createTaskButton = document.getElementById('task-create');
const taskHeading = document.getElementById('task-edit-heading');
const deleteTaskButton = document.getElementById('task-delete');

const priorities = {
    low: 'Nízka priorita',
    medium: 'Stredná priorita',
    high: 'Vysoká priorita'
};

function setTaskMode(isNew) {
    if (!canEditTasks) {
        taskHeading.textContent = 'Detail úlohy';
        return;
    }

    taskHeading.textContent = isNew
        ? 'Nová úloha'
        : 'Upraviť úlohu';

    saveDialogButton.textContent = isNew
        ? 'Vytvoriť úlohu'
        : 'Uložiť zmeny';

    deleteTaskButton.hidden = isNew;
    deleteTaskButton.disabled = isNew;
}

function updateTaskCard(taskCard, task) {
    const dueDate = task.due_date ?? '';

    taskCard.dataset.priority = task.priority;
    taskCard.dataset.dueDate = dueDate;
    taskCard.dataset.status = task.status;
    taskCard.dataset.assignedMemberId = task.assigned_member_id ?? '';

    taskCard.querySelector('.kanban-task-title').textContent = task.title;
    taskCard.setAttribute('aria-label', `Upraviť úlohu ${task.title}`);

    const description = taskCard.querySelector('.kanban-task-description');

    description.textContent = task.description ?? '';
    description.hidden = description.textContent === '';

    const assignee = taskCard.querySelector('.kanban-task-assignee');
    const assigneeName = task.assigned_member_name ?? '';

    assignee.querySelector('span').textContent = assigneeName;
    assignee.hidden = assigneeName === '';

    const priority = taskCard.querySelector('.task-priority');

    priority.textContent = priorities[task.priority];
    priority.className = `task-priority priority-${task.priority}`;

    const dateElement = taskCard.querySelector('.kanban-task-due');
    const dateText = dateElement.querySelector('.kanban-task-due-text');

    dateElement.hidden = !dueDate;

    if (dueDate) {
        const [year, month, day] = dueDate.split('-');

        dateElement.dateTime = dueDate;
        dateText.textContent = `${Number(day)}. ${Number(month)}. ${year}`;
    } else {
        dateElement.removeAttribute('datetime');
        dateText.textContent = '';
    }
}

function moveTaskCard(taskCard, status) {
    const emptyMessage = document.querySelector(
        `.kanban-column[data-status="${status}"] .kanban-empty`
    );

    if (!emptyMessage) {
        return false;
    }

    emptyMessage.before(taskCard);

    return true;
}

function updateProjectSummary() {
    const totalTasks = taskCards.length;

    const completedTasks = document.querySelectorAll(
        '.task-card[data-status="done"]'
    ).length;

    const progress = totalTasks > 0
        ? Math.round(completedTasks / totalTasks * 100)
        : 0;

    document.querySelector('.project-summary-label span').textContent =
        `Dokončené: ${completedTasks} z ${totalTasks} úloh`;

    document.querySelector('.project-summary-label strong').textContent =
        `${progress} %`;

    const progressBar = document.querySelector('.project-summary progress');

    progressBar.value = completedTasks;
    progressBar.max = Math.max(1, totalTasks);
}

function closeDialog() {
    dialog.close();
}


createTaskButton?.addEventListener('click', () => {
    if (saveDialogButton.disabled) {
        return;
    }

    taskEditForm.reset();
    taskPreviewId.value = '';

    setTaskMode(true);
    hideAttachments();
    dialog.showModal();
});

taskCards.forEach(taskCard => {
    taskCard.addEventListener('click', () => {
        if (saveDialogButton?.disabled) {
            return;
        }

        setTaskMode(false);
        taskPreviewId.value = taskCard.dataset.taskId;
        taskPreviewTitle.value = taskCard.querySelector('.kanban-task-title').textContent.trim();

        const taskCardDescription = taskCard.querySelector('.kanban-task-description');

        taskPreviewDescription.value = taskCardDescription.textContent.trim();
        taskPreviewPriority.value = taskCard.dataset.priority;
        taskPreviewStatus.value = taskCard.dataset.status;
        taskPreviewDueDate.value = taskCard.dataset.dueDate;
        taskPreviewAssignee.value = taskCard.dataset.assignedMemberId;

        openAttachments(taskPreviewId.value);
        dialog.showModal();
    });

    taskCard.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            taskCard.click();
        }
    });
});

dialog.addEventListener('close', hideAttachments);
closeDialogButton.addEventListener('click', closeDialog);
cancelDialogButton.addEventListener('click', closeDialog);

taskEditForm.addEventListener('submit', async (event) => {
    if (!canEditTasks || saveDialogButton.disabled) {
        event.preventDefault();
        return;
    }

    if (event.submitter?.id === 'task-delete') {
        if (!taskPreviewId.value) {
            event.preventDefault();
        }
        return;
    }

    if (!taskPreviewId.value) {
        return;
    }

    event.preventDefault();

    saveDialogButton.disabled = true;

    try {
        const result = await fetchJson(taskEditForm.action, {
            method: 'POST',
            body: new FormData(taskEditForm)
        });

        if (!result.task) {
            throw new Error('Uloženie nebolo úspešné.');
        }

        const taskCard = document.querySelector(`.task-card[data-task-id="${result.task.id}"]`);

        if (!taskCard) {
            window.location.reload();
            return;
        }

        const previousStatus = taskCard.dataset.status;

        updateTaskCard(taskCard, result.task);

        if (previousStatus !== result.task.status && !moveTaskCard(taskCard, result.task.status)) {
            window.location.reload();
            return;
        }

        updateProjectSummary();
        applyFilters();
        closeDialog();

    } catch (error) {
        console.error('Chyba pri ukladaní úlohy:', error);
        alert('Úlohu sa nepodarilo uložiť.');
    } finally {
        saveDialogButton.disabled = false;
    }
});
