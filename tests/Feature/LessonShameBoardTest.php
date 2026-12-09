<?php

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

function shameLesson(): Lesson
{
    $course = Course::factory()->published()->create(['monthly_price' => 0]);
    $lesson = Lesson::factory()->published()->for(Unit::factory()->for($course))->create();
    attachWords($lesson, Word::factory()->create());

    return $lesson->fresh();
}

/**
 * Learners of a classroom, each with a score row in the lesson when `score` is given: [name, score|null, percent].
 *
 * @param  list<array{0: string, 1: int|null, 2: int}>  $learners
 * @return array<string, User>
 */
function classmates(Classroom $classroom, Lesson $lesson, array $learners): array
{
    $created = [];

    foreach ($learners as [$name, $score, $percent]) {
        $created[$name] = User::factory()->create(['name' => $name, 'classroom_id' => $classroom->id]);

        if ($score !== null) {
            $lesson->scores()->create(['user_id' => $created[$name]->id, 'score' => $score, 'percent' => $percent]);
        }
    }

    return $created;
}

/**
 * The list of the shame board card (the page has other lists of learners: the top 10 of the lesson, the leaderboard).
 */
function shameCard(TestResponse $response): string
{
    return Str::before(Str::after($response->getContent(), 'BXH xấu hổ'), '</ol>');
}

function lessonUrl(Lesson $lesson, string $name = 'lessons.show'): string
{
    return route($name, [$lesson->unit->course, $lesson->unit, $lesson, ...($name === 'lessons.review.show' ? [1] : [])]);
}

it('lists the classmates under 30% progress, the furthest behind first, once 50% of the class started the lesson', function () {
    $lesson = shameLesson();
    $classroom = Classroom::factory()->create();
    $class = classmates($classroom, $lesson, [
        ['Gioi1', 400, 100], ['Gioi2', 380, 100], ['Gioi3', 350, 83], ['Gioi4', 300, 67],
        ['Cham90', 90, 17], ['Cham20', 20, 17], ['ZeroRow', 0, 0],
        ['ChuaHoc1', null, 0], ['ChuaHoc2', null, 0], ['ChuaHoc3', null, 0],
    ]);

    $this->actingAs($class['ChuaHoc3']);

    $response = $this->get(lessonUrl($lesson))->assertOk()->assertSee('BXH xấu hổ');

    expect(shameCard($response))
        ->toContain('ChuaHoc3')
        ->not->toContain('Gioi1')
        ->and(array_map(fn (string $name): int|false => mb_strpos(shameCard($response), $name), ['ChuaHoc3', 'ChuaHoc2', 'ChuaHoc1', 'ZeroRow', 'Cham20', 'Cham90']))
        ->toBe(collect(['ChuaHoc3', 'ChuaHoc2', 'ChuaHoc1', 'ZeroRow', 'Cham20', 'Cham90'])->map(fn (string $name): int|false => mb_strpos(shameCard($response), $name))->sort()->values()->all());
});

it('shows nothing while fewer than 50% of the class started the lesson', function () {
    $lesson = shameLesson();
    $classroom = Classroom::factory()->create();
    $class = classmates($classroom, $lesson, [
        ['A1', 100, 100], ['A2', 100, 100], ['A3', 100, 100], ['A4', 100, 100],
        ['Cham1', null, 0], ['Cham2', null, 0], ['Cham3', null, 0], ['Cham4', null, 0], ['Cham5', null, 0], ['Cham6', null, 0],
    ]);

    $this->actingAs($class['A1']);

    $this->get(lessonUrl($lesson))->assertOk()->assertDontSee('BXH xấu hổ')->assertDontSee('Cham1');
});

it('shows nothing to a guest or to a learner without a classroom', function () {
    $lesson = shameLesson();
    $classroom = Classroom::factory()->create();
    classmates($classroom, $lesson, [['Gioi', 100, 100], ['Cham', 5, 10]]);

    $this->get(lessonUrl($lesson))->assertOk()->assertDontSee('BXH xấu hổ');

    $this->actingAs(User::factory()->create(['classroom_id' => null]));

    $this->get(lessonUrl($lesson))->assertOk()->assertDontSee('BXH xấu hổ');
});

it('lists only the learners of the classroom of the viewer, not admins or other classrooms', function () {
    $lesson = shameLesson();
    $classroom = Classroom::factory()->create();
    $class = classmates($classroom, $lesson, [['Gioi1', 100, 100], ['Gioi2', 100, 100], ['ChamCungLop', 5, 10]]);
    classmates(Classroom::factory()->create(), $lesson, [['ChamLopKhac', 1, 5]]);
    User::factory()->admin()->create(['name' => 'QuanTriVien', 'classroom_id' => $classroom->id]);

    $this->actingAs($class['Gioi1']);

    $response = $this->get(lessonUrl($lesson))->assertOk()->assertSee('BXH xấu hổ');

    expect(shameCard($response))->toContain('ChamCungLop')->not->toContain('ChamLopKhac')->not->toContain('QuanTriVien');
});

it('shows the shame board on the review page too', function () {
    $lesson = shameLesson();
    $class = classmates(Classroom::factory()->create(), $lesson, [['Gioi', 100, 100], ['Cham', 5, 10]]);

    $this->actingAs($class['Gioi']);

    $this->get(lessonUrl($lesson, 'lessons.review.show'))->assertOk()->assertSee('BXH xấu hổ')->assertSee('Cham');
});
