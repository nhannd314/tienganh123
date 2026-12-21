// The class timetable (resources/views/admin/schedule/index.blade.php and schedule/week.blade.php). On the public page, clicking a
// slot with a note or homework opens them with its lesson. For an admin, clicking a slot opens a dialog with the classroom of the
// slot selected, its note and homework filled in; the dialog posts the date and shift of the slot, the chosen classroom, the note and
// the homework (a text and a lesson picked by course, then unit). Without a classroom these are disabled, since a slot with no class
// has nothing to note.
const dialog = document.querySelector('[data-schedule-dialog]');

// Open on the week of today (only marked when the month shown is the current one and the page was not just saved).
document.querySelector('[data-schedule-current-week]')?.scrollIntoView({ block: 'start' });

const courses = JSON.parse(dialog?.dataset.courses ?? '[]');

const viewDialog = document.querySelector('[data-schedule-view-dialog]');

if (viewDialog) {
    const lessonLink = viewDialog.querySelector('[data-schedule-view-lesson]');

    document.querySelectorAll('[data-schedule-view-button]').forEach((button) => {
        button.addEventListener('click', () => {
            viewDialog.querySelectorAll('[data-schedule-view]').forEach((element) => {
                element.textContent = button.dataset[element.dataset.scheduleView];
            });
            viewDialog.querySelectorAll('[data-schedule-view-section]').forEach((section) => {
                section.hidden = !button.dataset[section.dataset.scheduleViewSection];
            });

            lessonLink.textContent = button.dataset.lessonTitle;

            // Without an address the lesson is only named.
            if (button.dataset.lessonUrl) {
                lessonLink.href = button.dataset.lessonUrl;
            } else {
                lessonLink.removeAttribute('href');
            }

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
    const homeworkInput = dialog.querySelector('[data-schedule-homework]');
    const courseSelect = dialog.querySelector('[data-schedule-course]');
    const unitSelect = dialog.querySelector('[data-schedule-unit]');
    const lessonSelect = dialog.querySelector('[data-schedule-lesson]');

    const unitsOfCourse = () => courses.find((course) => String(course.id) === courseSelect.value)?.units ?? [];
    const lessonsOfUnit = () => unitsOfCourse().find((unit) => String(unit.id) === unitSelect.value)?.lessons ?? [];

    // Keep the placeholder (the first option) and offer the items after it.
    const fill = (select, items, selected = '') => {
        select.length = 1;
        select.append(...items.map((item) => new Option(item.title, item.id)));
        select.value = selected;
    };

    const toggleFields = () => {
        const empty = classroomSelect.value === '';

        noteInput.disabled = homeworkInput.disabled = courseSelect.disabled = empty;
        unitSelect.disabled = empty || courseSelect.value === '';
        lessonSelect.disabled = empty || unitSelect.value === '';
    };

    const selectLesson = (lessonId) => {
        const course = courses.find((item) => item.units.some((unit) => unit.lessons.some((lesson) => String(lesson.id) === lessonId)));
        const unit = course?.units.find((item) => item.lessons.some((lesson) => String(lesson.id) === lessonId));

        fill(courseSelect, courses, String(course?.id ?? ''));
        fill(unitSelect, unitsOfCourse(), String(unit?.id ?? ''));
        fill(lessonSelect, lessonsOfUnit(), unit ? lessonId : '');
    };

    classroomSelect.addEventListener('change', toggleFields);
    courseSelect.addEventListener('change', () => {
        fill(unitSelect, unitsOfCourse());
        fill(lessonSelect, []);
        toggleFields();
    });
    unitSelect.addEventListener('change', () => {
        fill(lessonSelect, lessonsOfUnit());
        toggleFields();
    });

    document.querySelectorAll('[data-schedule-slot]').forEach((slot) => {
        slot.addEventListener('click', () => {
            title.textContent = slot.dataset.title;
            dateInput.value = slot.dataset.date;
            shiftInput.value = slot.dataset.shift;
            classroomSelect.value = slot.dataset.classroom;
            noteInput.value = slot.dataset.note;
            homeworkInput.value = slot.dataset.homework;
            selectLesson(slot.dataset.lesson);
            toggleFields();

            dialog.showModal();
        });
    });

    dialog.querySelector('[data-schedule-cancel]').addEventListener('click', () => dialog.close());
}
