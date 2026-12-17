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

function shameBoardLessonUrl(Lesson $lesson, string $name = 'lessons.show'): string
{
    return route($name, [$lesson->unit->course, $lesson->unit, $lesson, ...($name === 'lessons.review.show' ? [1] : [])]);
}

it('lists the learners under 30% progress, the furthest behind first, once 50% of their class started the lesson', function () {
    $lesson = shameLesson();
    classmates(Classroom::factory()->create(), $lesson, [
        ['Gioi1', 400, 100], ['Gioi2', 380, 100], ['Gioi3', 350, 83], ['Gioi4', 300, 67],
        ['Cham90', 90, 17], ['Cham20', 20, 17], ['ZeroRow', 0, 0],
        ['ChuaHoc1', null, 0], ['ChuaHoc2', null, 0], ['ChuaHoc3', null, 0],
    ]);

    $response = $this->get(shameBoardLessonUrl($lesson))->assertOk()->assertSee('BXH xấu hổ');
    $names = ['ChuaHoc3', 'ChuaHoc2', 'ChuaHoc1', 'ZeroRow', 'Cham20', 'Cham90'];
    $positions = array_map(fn (string $name): int|false => mb_strpos(shameCard($response), $name), $names);

    expect(shameCard($response))->not->toContain('Gioi1')
        ->and($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('is open to everyone: a guest, a learner without a classroom and a learner of another classroom all see it', function () {
    $lesson = shameLesson();
    classmates(Classroom::factory()->create(), $lesson, [['Gioi', 100, 100], ['ChamLop1', 5, 10]]);
    $other = classmates(Classroom::factory()->create(), $lesson, [['GioiLop2', 100, 100]]);

    $this->get(shameBoardLessonUrl($lesson))->assertOk()->assertSee('BXH xấu hổ');

    $this->actingAs(User::factory()->create(['classroom_id' => null]));
    expect(shameCard($this->get(shameBoardLessonUrl($lesson))->assertOk()))->toContain('ChamLop1');

    $this->actingAs($other['GioiLop2']);
    expect(shameCard($this->get(shameBoardLessonUrl($lesson))->assertOk()))->toContain('ChamLop1');
});

it('shows nothing while fewer than 50% of every class started the lesson', function () {
    $lesson = shameLesson();
    classmates(Classroom::factory()->create(), $lesson, [
        ['A1', 100, 100], ['A2', 100, 100], ['A3', 100, 100], ['A4', 100, 100],
        ['Cham1', null, 0], ['Cham2', null, 0], ['Cham3', null, 0], ['Cham4', null, 0], ['Cham5', null, 0], ['Cham6', null, 0],
    ]);

    $this->get(shameBoardLessonUrl($lesson))->assertOk()->assertDontSee('BXH xấu hổ');
});

it('judges each classroom on its own and leaves out admins and learners without a classroom', function () {
    $lesson = shameLesson();
    $classroom = Classroom::factory()->create();
    classmates($classroom, $lesson, [['Gioi1', 100, 100], ['Gioi2', 100, 100], ['ChamLopDu', 5, 10]]);
    classmates(Classroom::factory()->create(), $lesson, [['Gioi3', 100, 100], ['ChuaHocA', null, 0], ['ChuaHocB', null, 0], ['ChuaHocC', null, 0]]);
    User::factory()->admin()->create(['name' => 'QuanTriVien', 'classroom_id' => $classroom->id]);
    User::factory()->create(['name' => 'KhongCoLop', 'classroom_id' => null]);

    $response = $this->get(shameBoardLessonUrl($lesson))->assertOk()->assertSee('BXH xấu hổ');

    expect(shameCard($response))->toContain('ChamLopDu')->toContain($classroom->name)
        ->not->toContain('ChuaHocA')
        ->not->toContain('QuanTriVien')
        ->not->toContain('KhongCoLop');
});

it('shows the shame board on the review page too', function () {
    $lesson = shameLesson();
    $class = classmates(Classroom::factory()->create(), $lesson, [['Gioi', 100, 100], ['Cham', 5, 10]]);

    $this->actingAs($class['Gioi']);

    $this->get(shameBoardLessonUrl($lesson, 'lessons.review.show'))->assertOk()->assertSee('BXH xấu hổ')->assertSee('Cham');
});

it('puts the classroom label next to the learners of the top 10, the leaderboard and the lesson results', function () {
    $lesson = shameLesson();
    $classroom = Classroom::factory()->create(['name' => 'Lop Hoa Mai']);
    $class = classmates($classroom, $lesson, [['HocSinhGioi', 400, 100]]);
    $loner = User::factory()->create(['name' => 'KhongCoLopNao', 'classroom_id' => null]);
    $lesson->scores()->create(['user_id' => $loner->id, 'score' => 100, 'percent' => 50]);

    $top = $this->get(shameBoardLessonUrl($lesson))->assertOk()->assertSee('Lop Hoa Mai');

    expect(Str::after($top->getContent(), 'Top 10 bài học này'))->toContain('HocSinhGioi')->toContain('KhongCoLopNao');
    $this->get(route('lessons.learners', [$lesson->unit->course, $lesson->unit, $lesson]))->assertOk()->assertSee('Lop Hoa Mai');
});
