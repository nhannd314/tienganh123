<?php

use App\Filament\Resources\Classrooms\Pages\ViewClassroom;
use App\Filament\Resources\Classrooms\RelationManagers\StudentsRelationManager;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('lists only the learners of the classroom on its page, with their points, best first', function () {
    $this->actingAs(User::factory()->admin()->create());
    $lesson = Lesson::factory()->published()->for(Unit::factory()->for(Course::factory()->published()))->create();
    $classroom = Classroom::factory()->create();
    [$weak, $strong] = User::factory()->count(2)->create(['classroom_id' => $classroom->id]);
    $outsider = User::factory()->create(['classroom_id' => Classroom::factory()]);
    $lesson->scores()->create(['user_id' => $weak->id, 'score' => 60, 'percent' => 100]);
    $lesson->scores()->create(['user_id' => $strong->id, 'score' => 1200, 'percent' => 100]);

    $this->get(route('filament.admin.resources.classrooms.view', ['record' => $classroom]))->assertOk();
    $students = Livewire::test(StudentsRelationManager::class, ['ownerRecord' => $classroom, 'pageClass' => ViewClassroom::class]);

    $students->assertCanSeeTableRecords([$strong, $weak], inOrder: true)
        ->assertCanNotSeeTableRecords([$outsider])
        ->assertTableColumnStateSet('lesson_scores_sum_score', 1200, $strong);
});
