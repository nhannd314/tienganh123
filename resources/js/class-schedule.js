// The class timetable (resources/views/admin/schedule/index.blade.php and schedule/week.blade.php). On the public page, clicking a
// slot with a note or lessons opens them. For an admin, clicking a slot opens a dialog with the classroom of the slot selected,
// its notes filled in; the dialog posts the date and shift of the slot, the chosen classroom, the note for the admin, the note
// for the learners and the lessons (picked by course, then unit, then ticked; the picks of several courses and units
// add up in one list). Without a classroom these are disabled, since a slot with no class has nothing
// to note.
const dialog = document.querySelector('[data-schedule-dialog]');

// Open on the week of today (only marked when the month shown is the current one and the page was not just saved).
document.querySelector('[data-schedule-current-week]')?.scrollIntoView({ block: 'start' });

// Hovering (or tabbing to) a slot with a note or lessons shows them in a card beside it.
const tooltip = document.querySelector('[data-schedule-tooltip]');

if (tooltip) {
    const gap = 4;
    const hide = () => (tooltip.hidden = true);

    const show = (cell) => {
        tooltip.replaceChildren(cell.querySelector('template[data-schedule-hover-card]').content.cloneNode(true));
        tooltip.hidden = false;

        const cellBox = cell.getBoundingClientRect();
        const { offsetWidth: width, offsetHeight: height } = tooltip;
        const left = cellBox.left + cellBox.width / 2 - width / 2;
        const below = cellBox.bottom + gap;
        // Above the cell when there is no room under it.
        const top = below + height > window.innerHeight ? cellBox.top - gap - height : below;

        tooltip.style.left = `${Math.max(gap, Math.min(left, document.documentElement.clientWidth - width - gap))}px`;
        tooltip.style.top = `${Math.max(gap, top)}px`;
    };

    document.querySelectorAll('[data-schedule-hover]').forEach((cell) => {
        // A tap opens the dialog of the slot, so only a mouse hovers.
        cell.addEventListener('pointerenter', (event) => event.pointerType === 'mouse' && show(cell));
        cell.addEventListener('pointerleave', hide);
        cell.addEventListener('focusin', (event) => event.target.matches(':focus-visible') && show(cell));
        cell.addEventListener('focusout', hide);
        cell.addEventListener('click', hide);
    });

    // The card is fixed to the window, so it would drift from its cell.
    window.addEventListener('scroll', hide, { capture: true, passive: true });
    document.addEventListener('keydown', (event) => event.key === 'Escape' && hide());
}

const courses = JSON.parse(dialog?.dataset.courses ?? '[]');

const viewDialog = document.querySelector('[data-schedule-view-dialog]');

if (viewDialog) {
    const lessonList = viewDialog.querySelector('[data-schedule-view-lessons]');

    document.querySelectorAll('[data-schedule-view-button]').forEach((button) => {
        button.addEventListener('click', () => {
            viewDialog.querySelectorAll('[data-schedule-view]').forEach((element) => {
                element.textContent = button.dataset[element.dataset.scheduleView];
            });
            viewDialog.querySelectorAll('[data-schedule-view-section]').forEach((section) => {
                section.hidden = !button.dataset[section.dataset.scheduleViewSection];
            });

            lessonList.replaceChildren(
                ...JSON.parse(button.dataset.lessons || '[]').map((lesson) => {
                    const item = document.createElement('li');
                    const link = document.createElement('a');

                    link.className = 'type-body break-words';
                    link.textContent = lesson.title;

                    // Without an address the lesson is only named.
                    if (lesson.url) {
                        link.href = lesson.url;
                    }

                    item.append(link);

                    return item;
                }),
            );

            viewDialog.showModal();
        });
    });

    viewDialog.querySelector('[data-schedule-view-close]').addEventListener('click', () => viewDialog.close());
    // A click on the backdrop lands on the dialog itself.
    viewDialog.addEventListener('click', (event) => event.target === viewDialog && viewDialog.close());
}

if (dialog) {
    const title = dialog.querySelector('[data-schedule-dialog-title]');
    const dateInput = dialog.querySelector('[data-schedule-date]');
    const shiftInput = dialog.querySelector('[data-schedule-shift]');
    const classroomSelect = dialog.querySelector('[data-schedule-classroom]');
    const noteInput = dialog.querySelector('[data-schedule-note]');
    const studentNoteInput = dialog.querySelector('[data-schedule-student-note]');
    const courseSelect = dialog.querySelector('[data-schedule-course]');
    const unitSelect = dialog.querySelector('[data-schedule-unit]');
    const lessonList = dialog.querySelector('[data-schedule-lessons]');
    const lessonOption = dialog.querySelector('[data-schedule-lesson-option]');

    const unitsOfCourse = () => courses.find((course) => String(course.id) === courseSelect.value)?.units ?? [];
    const lessonsOfUnit = () => unitsOfCourse().find((unit) => String(unit.id) === unitSelect.value)?.lessons ?? [];
    const selectedList = dialog.querySelector('[data-schedule-selected-list]');
    const selectedItem = dialog.querySelector('[data-schedule-selected-item]');
    // Ids of the lessons picked for the slot, kept while other courses and units are browsed.
    const picked = new Set();

    // Keep the placeholder (the first option) and offer the items after it.
    const fill = (select, items, selected = '') => {
        select.length = 1;
        select.append(...items.map((item) => new Option(item.title, item.id)));
        select.value = selected;
    };

    // A checkbox per lesson of the unit; the list is hidden until a unit is chosen.
    const fillLessons = () => {
        lessonList.replaceChildren(
            ...lessonsOfUnit().map((lesson) => {
                const option = lessonOption.content.firstElementChild.cloneNode(true);
                const checkbox = option.querySelector('input');

                checkbox.value = lesson.id;
                checkbox.checked = picked.has(String(lesson.id));
                checkbox.addEventListener('change', () => {
                    picked[checkbox.checked ? 'add' : 'delete'](checkbox.value);
                    fillSelected();
                });
                option.querySelector('span').textContent = lesson.title;

                return option;
            }),
        );
        lessonList.hidden = lessonList.childElementCount === 0;
    };

    // The picked lessons in the order of their course and unit, each with a button to drop it.
    const fillSelected = () => {
        const lessons = courses.flatMap((course) =>
            course.units.flatMap((unit) =>
                unit.lessons
                    .filter((lesson) => picked.has(String(lesson.id)))
                    .map((lesson) => ({ id: String(lesson.id), title: `${course.title} · ${unit.title} · ${lesson.title}` })),
            ),
        );

        selectedList.replaceChildren(
            ...lessons.map((lesson) => {
                const item = selectedItem.content.firstElementChild.cloneNode(true);
                const remove = item.querySelector('button');

                item.querySelector('input').value = lesson.id;
                item.querySelector('span').textContent = lesson.title;
                remove.setAttribute('aria-label', `Bỏ ${lesson.title}`);
                remove.addEventListener('click', () => {
                    picked.delete(lesson.id);
                    fillLessons();
                    fillSelected();
                });

                return item;
            }),
        );
        selectedList.parentElement.hidden = lessons.length === 0;
    };

    const toggleFields = () => {
        const empty = classroomSelect.value === '';

        noteInput.disabled = studentNoteInput.disabled = courseSelect.disabled = empty;
        unitSelect.disabled = empty || courseSelect.value === '';
        lessonList.querySelectorAll('input').forEach((checkbox) => (checkbox.disabled = empty));
        selectedList.querySelectorAll('input, button').forEach((element) => (element.disabled = empty));
    };

    // The pickers open on the unit of the first lesson of the slot.
    const selectLessons = (lessonIds) => {
        const hasSelected = (unit) => unit.lessons.some((lesson) => lessonIds.includes(String(lesson.id)));
        const course = courses.find((item) => item.units.some(hasSelected));
        const unit = course?.units.find(hasSelected);

        picked.clear();
        lessonIds.forEach((id) => picked.add(id));
        fill(courseSelect, courses, String(course?.id ?? ''));
        fill(unitSelect, unitsOfCourse(), String(unit?.id ?? ''));
        fillLessons();
        fillSelected();
    };

    classroomSelect.addEventListener('change', toggleFields);
    courseSelect.addEventListener('change', () => {
        fill(unitSelect, unitsOfCourse());
        fillLessons();
        toggleFields();
    });
    unitSelect.addEventListener('change', () => {
        fillLessons();
        toggleFields();
    });

    document.querySelectorAll('[data-schedule-slot]').forEach((slot) => {
        slot.addEventListener('click', () => {
            title.textContent = slot.dataset.title;
            dateInput.value = slot.dataset.date;
            shiftInput.value = slot.dataset.shift;
            classroomSelect.value = slot.dataset.classroom;
            noteInput.value = slot.dataset.note;
            studentNoteInput.value = slot.dataset.studentNote;
            selectLessons(slot.dataset.lessons.split(',').filter(Boolean));
            toggleFields();

            dialog.showModal();
        });
    });

    dialog.querySelector('[data-schedule-cancel]').addEventListener('click', () => dialog.close());
}
