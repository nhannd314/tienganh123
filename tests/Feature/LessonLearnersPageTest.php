<?php

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonScore;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists the learners who scored in the lesson in one table per classroom, those without one last', function () {
    $course = Course::factory()->create(['is_published' => true]);
    $unit = Unit::factory()->for($course)->create();
    $lesson = Lesson::factory()->for($unit)->create(['is_published' => true]);
    $classB = Classroom::factory()->create(['name' => 'Lớp B']);
    $classA = Classroom::factory()->create(['name' => 'Lớp A']);

    foreach ([[null, 'Không Lớp', 900], [$classB, 'Bé Bi', 10], [$classA, 'An An', 20], [$classA, 'Anh Anh', 30]] as [$classroom, $name, $points]) {
        LessonScore::factory()->for($lesson)->for(User::factory()->create(['name' => $name, 'classroom_id' => $classroom?->id]))->create(['score' => $points]);
    }

    $this->get(route('lessons.learners', [$course, $unit, $lesson]))
        ->assertOk()
        ->assertSee('Số câu đúng')
        ->assertSeeInOrder(['Lớp A', 'Anh Anh', 'An An', 'Lớp B', 'Bé Bi', 'Chưa có lớp', 'Không Lớp']);
});

it('shows the button to the details in the lesson sidebar', function () {
    $course = Course::factory()->create(['is_published' => true]);
    $unit = Unit::factory()->for($course)->create();
    $lesson = Lesson::factory()->for($unit)->create(['is_published' => true]);

    $this->get(route('lessons.show', [$course, $unit, $lesson]))
        ->assertOk()
        ->assertSee(route('lessons.learners', [$course, $unit, $lesson]), false);
});
