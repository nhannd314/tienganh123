<?php

use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Filament\Resources\Users\Actions\ImportUsersAction;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use App\Services\Leaderboard;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('soft deletes a record from the admin and restores it', function (string $page, Closure $makeRecord) {
    $this->actingAs(User::factory()->create());
    $record = $makeRecord();

    Livewire::test($page, ['record' => $record->getRouteKey()])
        ->callAction(DeleteAction::class);

    $this->assertSoftDeleted($record);

    Livewire::test($page, ['record' => $record->getRouteKey()])
        ->callAction(RestoreAction::class);

    $this->assertNotSoftDeleted($record);
})->with([
    'course' => [EditCourse::class, fn () => Course::factory()->create()],
    'unit' => [EditUnit::class, fn () => Unit::factory()->create()],
    'lesson' => [EditLesson::class, fn () => Lesson::factory()->create()],
    'user' => [EditUser::class, fn () => User::factory()->create()],
]);

it('hides the lesson page once the course, unit or lesson is deleted', function (string $deleted) {
    $lesson = Lesson::factory()->published()->for(Unit::factory()->for(Course::factory()->published()))->create(['is_free' => true]);
    $url = route('lessons.show', [$lesson->unit->course, $lesson->unit, $lesson]);

    $this->get($url)->assertOk();

    match ($deleted) {
        'course' => $lesson->unit->course->delete(),
        'unit' => $lesson->unit->delete(),
        'lesson' => $lesson->delete(),
    };

    $this->get($url)->assertNotFound();
})->with(['course', 'unit', 'lesson']);

it('keeps the units and lessons of a soft deleted course', function () {
    $lesson = Lesson::factory()->create();
    $unit = $lesson->unit;

    $unit->course->delete();

    $this->assertNotSoftDeleted($unit);
    $this->assertNotSoftDeleted($lesson);
});

it('keeps the lessons of a soft deleted unit, which can still be edited', function () {
    $this->actingAs(User::factory()->create());
    $lesson = Lesson::factory()->published()->create();
    $unitId = $lesson->unit_id;

    $lesson->unit->delete();

    Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
        ->assertActionHidden('open')
        ->fillForm(['title' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($lesson->refresh())
        ->title->toBe('Renamed')
        ->unit_id->toBe($unitId)
        ->deleted_at->toBeNull();
});

it('does not offer a deleted unit to other lessons', function () {
    $this->actingAs(User::factory()->create());
    $deletedUnit = Unit::factory()->create();
    $deletedUnit->delete();

    Livewire::test(EditLesson::class, ['record' => Lesson::factory()->create()->getRouteKey()])
        ->fillForm(['unit_id' => $deletedUnit->id])
        ->call('save')
        ->assertHasFormErrors(['unit_id']);
});

it('removes the units and lessons below a force deleted record', function (string $deleted) {
    $lesson = Lesson::factory()->create();
    $unit = $lesson->unit;

    match ($deleted) {
        'course' => $unit->course->forceDelete(),
        'unit' => $unit->forceDelete(),
    };

    $this->assertModelMissing($unit);
    $this->assertModelMissing($lesson);
})->with(['course', 'unit']);

it('does not reuse the slug of a deleted course', function () {
    Course::factory()->create(['title' => 'Phonics', 'slug' => null])->delete();

    expect(Course::factory()->create(['title' => 'Phonics', 'slug' => null])->slug)->toBe('phonics-1');
});

it('keeps the admin lesson page working when the course of the lesson is deleted', function () {
    $this->actingAs(User::factory()->create());
    $lesson = Lesson::factory()->published()->create();
    $lesson->unit->course->delete();

    Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
        ->assertOk()
        ->assertActionHidden('open');
});

it('does not let a soft deleted user sign in', function () {
    $user = User::factory()->create(['password' => 'secret123']);
    $user->delete();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'secret123']);

    $this->assertGuest();
});

it('leaves a soft deleted user out of the rankings but keeps their score', function () {
    $lesson = Lesson::factory()->published()->for(Unit::factory()->for(Course::factory()->published()))->create();
    $user = User::factory()->create();
    $score = $lesson->scores()->create(['user_id' => $user->id, 'score' => 10, 'percent' => 50]);
    expect(app(Leaderboard::class)->top())->toHaveCount(1);

    $user->delete();

    expect(app(Leaderboard::class)->top())->toBe([])
        ->and(app(Leaderboard::class)->rankedCount())->toBe(0)
        ->and($lesson->topScores())->toBeEmpty()
        ->and($lesson->unit->course->topLearners())->toBeEmpty();
    $this->assertModelExists($score);
});

it('skips an imported user whose email belongs to a soft deleted user', function () {
    User::factory()->create(['email' => 'an@example.com'])->delete();

    $result = ImportUsersAction::import('An|an@example.com', false, null);

    expect($result['created'])->toBe(0)
        ->and($result['skipped'])->toHaveCount(1);
});
