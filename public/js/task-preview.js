import {
    openAttachments,
    hideAttachments
} from './task-attachments.js';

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
const taskEditForm = document.getElementById('task-edit-form');

const createTaskButton = document.getElementById('task-create');
const taskHeading = document.getElementById('task-edit-heading');
const deleteTaskButton = document.getElementById('task-delete');

let isCreatingTask = false;

const priorities = {
    low: 'Nízka priorita',
    medium: 'Stredná priorita',
    high: 'Vysoká priorita'
};

function setTaskMode(isNew) {
    isCreatingTask = isNew;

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

function formatDateString(dueDate) {
    if (!dueDate) {
        return '';
    }
    return dueDate.slice(0, 10);
}

function updateTaskCard(taskCard, task) {
    taskCard.dataset.priority = task.priority;
    taskCard.dataset.dueDate = formatDateString(task.due_date);
    taskCard.dataset.status = task.status;

    taskCard.querySelector('.kanban-task-title').textContent = task.title;
    taskCard.setAttribute('aria-label', `Upraviť úlohu ${task.title}`);

    let description = taskCard.querySelector('.kanban-task-description');

    if (task.description) {
        if (!description) {
            description = document.createElement('p');
            description.classList.add('kanban-task-description');

            taskCard.querySelector('.kanban-task-bottom').before(description);
        }

        description.textContent = task.description;
    } else {
        description?.remove();
    }

    const priority = taskCard.querySelector('.task-priority');

    priority.textContent = priorities[task.priority];

    priority.classList.remove(
        'priority-low',
        'priority-medium',
        'priority-high'
    );

    priority.classList.add(`priority-${task.priority}`);

    const dueDate = formatDateString(task.due_date);
    let dateElement = taskCard.querySelector('.kanban-task-due');

    if (dueDate) {
        if (!dateElement) {
            dateElement = document.createElement('time');
            dateElement.classList.add('kanban-task-due');

            taskCard.querySelector('.kanban-task-bottom').append(dateElement);
        }

        dateElement.dateTime = dueDate;

        const [year, month, day] = dueDate.split('-');
        const formattedDate = `${Number(day)}. ${Number(month)}. ${year}`;

        let icon = dateElement.querySelector('img');

        if (!icon) {
            const iconUrl = document.getElementById('project-kanban').dataset.calendarIcon;

            if (iconUrl) {
                icon = document.createElement('img');
                icon.src = iconUrl;
                icon.alt = '';
                icon.width = 15;
                icon.height = 15;
            }
        }

        const dateText = document.createTextNode(formattedDate);

        if (icon) {
            dateElement.replaceChildren(icon, dateText);
        } else {
            dateElement.replaceChildren(dateText);
        }
    } else {
        dateElement?.remove();
    }
}

function moveTaskCard(taskCard, status) {
    const targetColumn = document.querySelector(
        `.kanban-column[data-status="${status}"]`
    );

    if (!targetColumn) {
        return false;
    }

    const taskList = targetColumn.querySelector('.task-list');
    const emptyMessage = taskList.querySelector('.kanban-empty');

    if (emptyMessage) {
        emptyMessage.before(taskCard);
    } else {
        const filterMessage = taskList.querySelector('.kanban-filter-empty');

        if (filterMessage) {
            filterMessage.before(taskCard);
        } else {
            taskList.append(taskCard);
        }
    }

    return true;
}

function updateProjectSummary() {
    const totalTasks = taskCards.length;

    const completedTasks = Array.from(taskCards).filter(
        taskCard => taskCard.dataset.status === 'done'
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
    taskPreviewPriority.value = 'medium';
    taskPreviewStatus.value = 'todo';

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

        taskPreviewDescription.value = (taskCardDescription?.textContent ?? '').trim();
        taskPreviewPriority.value = taskCard.dataset.priority;
        taskPreviewStatus.value = taskCard.dataset.status;
        taskPreviewDueDate.value = formatDateString(taskCard.dataset.dueDate);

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
        if (isCreatingTask || !taskPreviewId.value) {
            event.preventDefault();
        }
        return;
    }

    if (isCreatingTask) {
        return;
    }

    event.preventDefault();

    if (!taskEditForm.reportValidity()) {
        return;
    }

    if (!taskPreviewId.value) {
        alert('Chýba ID úlohy.');
        return;
    }

    saveDialogButton.disabled = true;

    try {
        const response = await fetch(taskEditForm.action, {
            method: 'POST',
            body: new FormData(taskEditForm),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();

        if (!result.success || !result.task) {
            throw new Error('Uloženie nebolo úspešné.');
        }

        const taskCard = Array.from(taskCards).find(
            card => card.dataset.taskId === String(result.task.id)
        );

        if (!taskCard) {
            window.location.reload();
            return;
        }

        const previousStatus = taskCard.dataset.status;

        updateTaskCard(taskCard, result.task);

        if (previousStatus !== result.task.status) {
            if (!moveTaskCard(taskCard, result.task.status)) {
                window.location.reload();
                return;
            }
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
