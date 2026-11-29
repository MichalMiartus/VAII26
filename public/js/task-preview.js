const dialog = document.getElementById('task-preview');
const closeDialogButton = document.getElementById('task-preview-close');
const taskCards = document.querySelectorAll('.task-card');
const taskPreviewTitle = document.getElementById('task-preview-title');
const taskPreviewDescription = document.getElementById('task-preview-description');
const taskPreviewPriority = document.getElementById('task-preview-priority');
const priorities = {
    low: 'Nízka',
    medium: 'Stredná',
    high: 'Vysoká'
}
taskCards.forEach(taskCard => {
    taskCard.addEventListener('click', () => {
        taskPreviewTitle.textContent = taskCard.querySelector('.kanban-task-title').textContent.trim();
        const taskCardDescription = taskCard.querySelector('.kanban-task-description');
        const shownPreviewDescription = (taskCardDescription?.textContent ?? '').trim();
        taskPreviewDescription.textContent = shownPreviewDescription || 'Úloha nemá popis.';
        taskPreviewPriority.textContent = priorities[taskCard.dataset.priority];
        taskPreviewPriority.classList.remove('priority-low', 'priority-medium', 'priority-high');
        taskPreviewPriority.classList.add(`priority-${taskCard.dataset.priority}`);
        dialog.showModal();
    });

    const editLink = taskCard.querySelector('.kanban-edit-link');

    editLink.addEventListener('click', (event) => {
        event.stopPropagation();
    });
});


closeDialogButton.addEventListener('click', () => {
    dialog.close();
});