<?php

use App\Enums\ClassShift;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * A signed-up user who belongs to the class (a new one when none is given).
 */
function classMember(?Classroom $classroom = null): User
{
    return User::factory()->create(['classroom_id' => ($classroom ?? Classroom::factory()->create())->id]);
}

it('shows the month to edit to an admin, the two weeks to a user of a class and sends a guest to sign in', function () {
    $this->get('/schedule')->assertRedirect(route('login'));

    $this->actingAs(classMember())->get('/schedule')->assertOk()->assertViewIs('schedule.week');

    $this->actingAs(User::factory()->admin()->create())->get('/schedule')->assertOk()->assertViewIs('admin.schedule.index');
});

it('shows no timetable to a user without a class', function () {
    ClassSession::factory()->create(['date' => now()->toDateString(), 'shift' => ClassShift::First]);

    $this->actingAs(User::factory()->create())->get('/schedule')
        ->assertOk()
        ->assertSee('Bạn chưa được xếp lớp')
        ->assertDontSee('<table', false);
});

it('shows the class of the user last week and this week with its notes, homework and lessons', function () {
    $this->travelTo('2026-03-11');
    [$own, $other] = Classroom::factory()->count(2)->sequence(['name' => 'Own Class'], ['name' => 'Other Class'])->create();
    $lesson = Lesson::factory()->published()->for(Unit::factory()->for(Course::factory()->published()))->create(['title' => 'Homework Lesson']);

    foreach ([['2026-02-24', $own, 'Too old'], ['2026-03-04', $own, 'Last week'], ['2026-03-10', $own, 'This week'], ['2026-03-11', $other, 'Not mine']] as [$date, $classroom, $note]) {
        ClassSession::factory()->create(['classroom_id' => $classroom->id, 'date' => $date, 'shift' => ClassShift::First, 'note' => $note.' note', 'homework' => $note.' homework', 'lesson_id' => $lesson->id]);
    }

    $this->actingAs(classMember($own))->get('/schedule')
        ->assertOk()
        ->assertSeeInOrder(['Tuần trước', '02/03 - 08/03/2026', 'Last week homework', 'Homework Lesson', 'Tuần này', '09/03 - 15/03/2026', 'This week homework'])
        ->assertSee(route('lessons.show', [$lesson->unit->course, $lesson->unit, $lesson]), false)
        ->assertDontSee('Too old')
        ->assertDontSee('week note')
        ->assertDontSee('Not mine')
        ->assertDontSee('Other Class')
        ->assertDontSee('data-schedule-slot', false);
});

it('shows both weeks even when the class has no session', function () {
    $this->travelTo('2026-03-11');

    $this->actingAs(classMember())->get('/schedule')->assertOk()->assertSee('02/03 - 08/03/2026')->assertSee('09/03 - 15/03/2026')->assertDontSee('data-schedule-view-button', false);
});

it('shows the classrooms scheduled in the requested month', function () {
    $classroom = Classroom::factory()->create(['name' => 'IELTS Sunrise']);
    ClassSession::factory()->create([
        'classroom_id' => $classroom->id,
        'date' => '2026-03-10',
        'shift' => ClassShift::Third,
    ]);

    $this->actingAs(User::factory()->admin()->create());

    $scheduledIn = fn (string $month) => $this->get('/schedule?month='.$month)->assertOk()->viewData('scheduledSessions')->get('2026-03-10|3');

    expect($scheduledIn('2026-03')->classroom->name)->toBe('IELTS Sunrise')
        ->and($scheduledIn('2026-05'))->toBeNull();
});

it('splits the month into Monday to Sunday weeks', function () {
    $this->actingAs(User::factory()->admin()->create());

    $weeks = $this->get('/schedule?month=2026-03')->viewData('weeks');

    expect($weeks)->toHaveCount(6)
        ->and($weeks[0][0]['date'])->toBe('2026-02-23')
        ->and($weeks[5][6]['date'])->toBe('2026-04-05');
});

it('falls back to the current month when the month is not valid', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/schedule?month=oops')->assertOk()->assertViewHas('month', fn ($month) => $month->format('Y-m') === now()->format('Y-m'));
});

it('sets the classroom of a slot, replacing the one it had', function () {
    [$first, $second] = Classroom::factory()->count(2)->create();
    ClassSession::factory()->create([
        'classroom_id' => $first->id,
        'date' => '2026-03-10',
        'shift' => ClassShift::First,
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->put('/schedule', ['month' => '2026-03', 'date' => '2026-03-10', 'shift' => 1, 'classroom_id' => $second->id, 'note' => 'Học bù'])
        ->assertRedirect(route('admin.schedule.index', ['month' => '2026-03']));

    expect(ClassSession::query()->pluck('note', 'classroom_id')->all())->toBe([$second->id => 'Học bù']);

    $this->put('/schedule', ['month' => '2026-03', 'date' => '2026-03-10', 'shift' => 1, 'classroom_id' => ''])->assertRedirect();

    expect(ClassSession::query()->count())->toBe(0);
});

it('does not let a regular user change the schedule', function () {
    $classroom = Classroom::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put('/schedule', ['month' => '2026-03', 'date' => '2026-03-10', 'shift' => 1, 'classroom_id' => $classroom->id])
        ->assertForbidden();

    expect(ClassSession::query()->count())->toBe(0);
});

it('links the schedule in the footer', function () {
    $this->get(route('home'))->assertOk()->assertSee('Lịch học')->assertSee(route('admin.schedule.index'));
});

it('rejects a slot that is not in the month shown', function () {
    $classroom = Classroom::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put('/schedule', ['month' => '2026-03', 'date' => '2026-04-01', 'shift' => 1, 'classroom_id' => $classroom->id])
        ->assertSessionHasErrors('date');

    expect(ClassSession::query()->count())->toBe(0);
});

it('counts the shifts of each classroom in the days of the month only', function () {
    [$first, $second] = Classroom::factory()->count(2)->create();

    foreach (['2026-02-28' => $first, '2026-03-01' => $first, '2026-03-31' => $first, '2026-04-01' => $first, '2026-03-15' => $second] as $date => $classroom) {
        ClassSession::factory()->create(['classroom_id' => $classroom->id, 'date' => $date, 'shift' => ClassShift::First]);
    }

    $this->actingAs(User::factory()->admin()->create());

    $this->get('/schedule?month=2026-03')->assertOk()->assertViewHas('shiftCounts', [$first->id => 2, $second->id => 1])
        ->assertSeeInOrder([$first->name, '70.000đ'])
        ->assertSeeInOrder([$second->name, '35.000đ'])
        ->assertSee('105.000đ');
});

it('shows the hours of each shift', function () {
    $this->actingAs(classMember())->get('/schedule')->assertOk()->assertSeeInOrder(['Ca 1', '7h30 - 9h30', 'Ca 2', '9h30 - 11h30', 'Ca 3', '14h - 16h', 'Ca 4', '16h30 - 18h30', 'Ca 5', '19h30 - 21h30']);

    $this->actingAs(User::factory()->admin()->create())->get('/schedule')->assertSee('7h30 - 9h30')->assertSee('19h30 - 21h30');
});

it('saves the homework of a slot and offers its lessons by course and unit', function () {
    $classroom = Classroom::factory()->create();
    $unit = Unit::factory()->for(Course::factory()->published())->create();
    $lesson = Lesson::factory()->published()->for($unit)->create();
    Lesson::factory()->for($unit)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put('/schedule', ['month' => '2026-03', 'date' => '2026-03-10', 'shift' => 1, 'classroom_id' => $classroom->id, 'homework' => ' Viết 5 câu ', 'lesson_id' => $lesson->id])
        ->assertSessionHasNoErrors();

    expect(ClassSession::query()->sole())
        ->homework->toBe('Viết 5 câu')
        ->lesson_id->toBe($lesson->id);

    $courses = $this->get('/schedule?month=2026-03')->assertOk()->assertSee('Bài tập về nhà')->viewData('homeworkCourses');

    expect($courses[0]['units'][0]['lessons'])->toHaveCount(1)
        ->and($courses[0]['units'][0]['lessons'][0]['id'])->toBe($lesson->id);
});

it('notifies the learners of the class when a slot is added or changed, until each one is opened', function () {
    $this->travelTo('2026-03-11');
    $classroom = Classroom::factory()->create();
    $member = classMember($classroom);
    $outsider = classMember();
    $admin = User::factory()->admin()->create();
    $slot = ['month' => '2026-03', 'date' => '2026-03-10', 'shift' => 1, 'classroom_id' => $classroom->id];

    $this->actingAs($admin)->put('/schedule', $slot);
    $this->put('/schedule', $slot);
    $this->put('/schedule', [...$slot, 'note' => 'Riêng admin']);
    $this->put('/schedule', [...$slot, 'note' => 'Riêng admin', 'homework' => 'Học từ mới']);

    expect($member->notifications()->get()->pluck('data.title')->sort()->values()->all())->toBe(['Lịch học và bài tập', 'Lịch học và bài tập đã được cập nhật'])
        ->and($outsider->notifications()->count())->toBe(0);

    $this->actingAs($member)->get(route('courses.index'))->assertSee('Thông báo (2 mới)')->assertSee('10/03/2026');

    [$first, $second] = $member->notifications()->get();

    $this->actingAs($outsider)->get(route('notifications.show', $first->id))->assertNotFound();

    $this->actingAs($member)->get(route('notifications.show', $first->id))->assertRedirect(route('admin.schedule.index'));
    $this->get('/schedule')->assertOk()->assertSee('Thông báo (1 mới)');

    $this->get(route('notifications.show', $second->id));
    $this->get('/schedule')->assertDontSee('1 mới');

    expect($member->unreadNotifications()->count())->toBe(0);
});
