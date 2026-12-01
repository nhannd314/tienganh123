// The class timetable (resources/views/admin/schedule/index.blade.php): clicking a slot opens a dialog with the classroom of the slot
// selected and its note filled in; the dialog posts the date and shift of the slot, the chosen classroom and the note. Without a
// classroom the note is disabled, since a slot with no class has nothing to note. Hovering or focusing a slot with a note shows the note
// in a popover above the slot (below it when there is no room above).
const dialog = document.querySelector('[data-schedule-dialog]');

// Open on the week of today (only marked when the month shown is the current one and the page was not just saved).
document.querySelector('[data-schedule-current-week]')?.scrollIntoView({ block: 'start' });

const notePopover = document.querySelector('[data-schedule-note-popover]');

if (notePopover) {
    const gap = 6;
    const margin = 8;
    let anchor = null;

    const hideNote = () => {
        anchor?.removeAttribute('aria-describedby');
        anchor = null;
        notePopover.togglePopover(false);
    };

    const showNote = (slot) => {
        hideNote();

        if (!slot.dataset.note) {
            return;
        }

        anchor = slot;
        anchor.setAttribute('aria-describedby', notePopover.id);
        notePopover.textContent = slot.dataset.note;
        notePopover.showPopover();

        const rect = slot.getBoundingClientRect();
        const { offsetWidth: width, offsetHeight: height } = notePopover;
        const left = Math.min(Math.max(rect.left + rect.width / 2 - width / 2, margin), document.documentElement.clientWidth - width - margin);
        const top = rect.top - gap - height >= margin ? rect.top - gap - height : rect.bottom + gap;

        notePopover.style.left = `${left}px`;
        notePopover.style.top = `${top}px`;
    };

    document.querySelectorAll('[data-schedule-slot]').forEach((slot) => {
        // Pointer events, unlike mouse events, also fire on the disabled slots of the neighbouring months.
        slot.addEventListener('pointerenter', () => showNote(slot));
        slot.addEventListener('pointerleave', hideNote);
        slot.addEventListener('focus', () => slot.matches(':focus-visible') && showNote(slot));
        slot.addEventListener('blur', hideNote);
        slot.addEventListener('click', hideNote);
    });

    // The popover is fixed to the viewport, so it would drift away from its slot while scrolling.
    window.addEventListener('scroll', hideNote, { capture: true, passive: true });
    document.addEventListener('keydown', (event) => event.key === 'Escape' && hideNote());
}

if (dialog) {
    const title = dialog.querySelector('[data-schedule-dialog-title]');
    const dateInput = dialog.querySelector('[data-schedule-date]');
    const shiftInput = dialog.querySelector('[data-schedule-shift]');
    const classroomSelect = dialog.querySelector('[data-schedule-classroom]');
    const noteInput = dialog.querySelector('[data-schedule-note]');

    classroomSelect.addEventListener('change', () => {
        noteInput.disabled = classroomSelect.value === '';
    });

    document.querySelectorAll('[data-schedule-slot]').forEach((slot) => {
        slot.addEventListener('click', () => {
            title.textContent = slot.dataset.title;
            dateInput.value = slot.dataset.date;
            shiftInput.value = slot.dataset.shift;
            classroomSelect.value = slot.dataset.classroom;
            noteInput.value = slot.dataset.note;
            noteInput.disabled = classroomSelect.value === '';

            dialog.showModal();
        });
    });

    dialog.querySelector('[data-schedule-cancel]').addEventListener('click', () => dialog.close());
}
