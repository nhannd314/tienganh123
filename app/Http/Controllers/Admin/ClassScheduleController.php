<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClassShift;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClassScheduleSlotRequest;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\ClassScheduleChanged;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * The class timetable (/schedule). An admin sees a month: one table per week (Monday to Sunday), a row per shift, and the classrooms that study
 * in each slot (one class per slot), with its notes and lessons. Clicking a slot opens a dialog to choose the classroom, write the notes and pick the lessons (see
 * resources/js/class-schedule.js). A signed-in user of a class sees two read-only tables, last week and this week, with the
 * slots, notes and lessons of their class only (see week); a guest is sent to sign in.
 */
class ClassScheduleController extends Controller
{
    /**
     * The fee of one shift (VND); the monthly summary multiplies it by the shifts of each classroom.
     */
    public const FEE_PER_SHIFT = 35_000;

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isAdmin()) {
            return $this->week($user);
        }

        $month = $this->resolveMonth($request->query('month'));
        $first = $month->startOfWeek(CarbonImmutable::MONDAY);
        $last = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $scheduledSessions = ClassSession::query()
            ->with(['classroom', 'lessons.unit.course'])
            ->whereDate('date', '>=', $first->toDateString())
            ->whereDate('date', '<=', $last->toDateString())
            ->get()
            ->keyBy(fn (ClassSession $session): string => $session->date->toDateString().'|'.$session->shift->value);

        return view('admin.schedule.index', [
            'month' => $month,
            'previousMonth' => $month->subMonth()->format('Y-m'),
            'nextMonth' => $month->addMonth()->format('Y-m'),
            'weeks' => $this->weeksOf($month),
            'scheduledSessions' => $scheduledSessions,
            'classrooms' => Classroom::query()->orderBy('name')->get(['id', 'name']),
            'shiftCounts' => $this->shiftCountsOf($month),
            'feePerShift' => self::FEE_PER_SHIFT,
            'shifts' => ClassShift::cases(),
            'homeworkCourses' => $this->homeworkCourses($scheduledSessions->flatMap(fn (ClassSession $session) => $session->lessons->modelKeys())->unique()->values()->all()),
        ]);
    }

    /**
     * The courses, units and lessons the lessons of a slot are chosen from: the published lessons, plus those already given in
     * the sessions shown, so saving a slot again never loses its lessons. Units and courses left without a lesson are skipped.
     *
     * @param  list<int>  $givenLessonIds
     * @return list<array{id: int, title: string, units: list<array{id: int, title: string, lessons: list<array{id: int, title: string}>}>}>
     */
    private function homeworkCourses(array $givenLessonIds): array
    {
        return Course::query()
            ->orderBy('sort_order')
            ->with(['units.lessons' => fn ($query) => $query->where(fn ($query) => $query->published()->orWhereIn('lessons.id', $givenLessonIds))])
            ->get()
            ->map(fn (Course $course): array => [
                'id' => $course->id,
                'title' => $course->title,
                'units' => $course->units
                    ->filter(fn (Unit $unit): bool => $unit->lessons->isNotEmpty())
                    ->map(fn (Unit $unit): array => [
                        'id' => $unit->id,
                        'title' => $unit->title,
                        'lessons' => $unit->lessons->map(fn (Lesson $lesson): array => ['id' => $lesson->id, 'title' => $lesson->title])->values()->all(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $course): bool => $course['units'] !== [])
            ->values()
            ->all();
    }

    /**
     * The read-only timetable of the class of a user who is not an admin: last week and this week, Monday to Sunday. A user
     * without a class is only told so.
     */
    private function week(User $user): View
    {
        $thisMonday = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $weeks = collect(['Tuần trước' => $thisMonday->subWeek(), 'Tuần này' => $thisMonday])
            ->map(fn (CarbonImmutable $monday): array => collect(range(0, 6))->map(fn (int $offset): CarbonImmutable => $monday->addDays($offset))->all())
            ->all();

        return view('schedule.week', [
            'hasClassroom' => $user->classroom_id !== null,
            'weeks' => $user->classroom_id === null ? [] : $weeks,
            'scheduledSessions' => ClassSession::query()
                ->with(['classroom', 'lessons.unit.course'])
                ->where('classroom_id', $user->classroom_id)
                ->whereDate('date', '>=', $thisMonday->subWeek()->toDateString())
                ->whereDate('date', '<=', $thisMonday->endOfWeek(CarbonImmutable::SUNDAY)->toDateString())
                ->get()
                ->keyBy(fn (ClassSession $session): string => $session->date->toDateString().'|'.$session->shift->value),
            'shifts' => ClassShift::cases(),
        ]);
    }

    /**
     * Set the classroom of one slot (a slot holds one class at most) with its notes and lessons; no classroom empties the slot.
     * The learners of the class are notified when the slot is added or its note for learners or lessons change (the other
     * note is for the admin only).
     */
    public function update(UpdateClassScheduleSlotRequest $request): RedirectResponse
    {
        $date = $request->validated('date');
        $shift = (int) $request->validated('shift');
        $classroomId = $request->validated('classroom_id');
        $note = $request->validated('note');
        $studentNote = $request->validated('student_note');
        $lessonIds = array_map(intval(...), $request->validated('lesson_ids') ?? []);

        $slot = ClassSession::query()->whereDate('date', $date)->where('shift', $shift);

        if (blank($classroomId)) {
            $slot->delete();
        } else {
            $session = $slot->first() ?? new ClassSession(['date' => $date, 'shift' => $shift]);

            $session->fill([
                'classroom_id' => (int) $classroomId,
                'note' => filled($note) ? trim($note) : null,
                'student_note' => filled($studentNote) ? trim($studentNote) : null,
            ]);

            $isNew = ! $session->exists;

            $isNews = $session->isDirty(['classroom_id', 'student_note']);

            $session->save();

            $lessonChanges = $session->lessons()->sync($lessonIds);
            $isNews = $isNews || $lessonChanges['attached'] !== [] || $lessonChanges['detached'] !== [];

            if ($isNews) {
                Notification::send(User::query()->where('classroom_id', $session->classroom_id)->get(), new ClassScheduleChanged($session, $isNew));
            }
        }

        return redirect()->route('admin.schedule.index', ['month' => substr($date, 0, 7)])->with('status', 'Đã lưu lịch học.');
    }

    /**
     * How many shifts each classroom has in the days of the month itself (not of the neighbouring months' days shown in its weeks).
     *
     * @return array<int, int> classroom id => shifts
     */
    private function shiftCountsOf(CarbonImmutable $month): array
    {
        return ClassSession::query()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->endOfMonth()->toDateString())
            ->selectRaw('classroom_id, count(*) as shifts')
            ->groupBy('classroom_id')
            ->pluck('shifts', 'classroom_id')
            ->map(fn (mixed $shifts): int => (int) $shifts)
            ->all();
    }

    /**
     * The month asked for as Y-m, else the current one.
     */
    private function resolveMonth(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1) {
            return CarbonImmutable::createFromFormat('Y-m-d', $value.'-01')->startOfDay();
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    /**
     * The weeks (Monday to Sunday) that overlap the month, each as its seven days.
     *
     * @return list<list<array{date: string, inMonth: bool, isToday: bool}>>
     */
    private function weeksOf(CarbonImmutable $month): array
    {
        $cursor = $month->startOfWeek(CarbonImmutable::MONDAY);
        $last = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $weeks = [];

        while ($cursor <= $last) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $week[] = [
                    'date' => $cursor->toDateString(),
                    'inMonth' => $cursor->month === $month->month,
                    'isToday' => $cursor->isToday(),
                ];
                $cursor = $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return $weeks;
    }
}
