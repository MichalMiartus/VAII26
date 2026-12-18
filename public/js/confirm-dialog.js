const confirmDialog = document.getElementById('confirm-dialog');
const confirmTitle = document.getElementById('confirm-title');
const confirmMessage = document.getElementById('confirm-message');

let selectedButton = null;

document.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-confirm]');

    if (!button || !button.form) {
        return;
    }

    event.preventDefault();

    selectedButton = button;

    confirmTitle.textContent = button.dataset.confirmTitle;
    confirmMessage.textContent = button.dataset.confirm;

    confirmDialog.returnValue = 'cancel';
    confirmDialog.showModal();
});

confirmDialog.addEventListener('close', () => {
    if (confirmDialog.returnValue === 'confirm' && selectedButton) {
        selectedButton.form.requestSubmit(selectedButton);
    }

    selectedButton = null;
});