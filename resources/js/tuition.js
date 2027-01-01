// The tuition page of an admin (resources/views/admin/tuition/index.blade.php): clicking a month of a learner opens a dialog with
// what they paid for it; it posts the learner and month with the amount (0 for not paid), day paid and note.
const dialog = document.querySelector('[data-tuition-dialog]');

if (dialog) {
    const field = (name) => dialog.querySelector(`[data-tuition-${name}]`);

    document.querySelectorAll('[data-tuition-cell]').forEach((cell) => {
        cell.addEventListener('click', () => {
            field('title').textContent = cell.dataset.title;
            field('user').value = cell.dataset.user;
            field('month').value = cell.dataset.month;
            field('amount').value = cell.dataset.amount;
            field('note').value = cell.dataset.note;
            field('paid-on').value = cell.dataset.paidOn;

            dialog.showModal();
        });
    });

    field('cancel').addEventListener('click', () => dialog.close());
}

// After saving or approving, the page reloads at the month that changed.
document.querySelector('[data-tuition-saved]')?.scrollIntoView({ block: 'center', inline: 'nearest' });

// The button of a pending bank transfer opens a dialog to pick the learner and the month it pays, then posts to its approve route.
const approveDialog = document.querySelector('[data-approve-dialog]');

if (approveDialog) {
    const approveField = (name) => approveDialog.querySelector(`[data-approve-${name}]`);

    document.querySelectorAll('[data-approve-open]').forEach((button) => {
        button.addEventListener('click', () => {
            approveField('form').action = button.dataset.action;
            approveField('title').textContent = button.dataset.title;
            approveField('user').value = button.dataset.user;
            approveField('month').value = button.dataset.month;

            approveDialog.showModal();
        });
    });

    approveField('cancel').addEventListener('click', () => approveDialog.close());
}
