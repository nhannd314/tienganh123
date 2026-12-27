<?php

use App\Enums\HomeworkSubmissionType;
use App\Filament\Resources\Homework\Pages\ManageHomework;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\RelationManagers\HomeworkSubmissionsRelationManager;
use App\Models\Course;
use App\Models\HomeworkSubmission;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(HomeworkSubmission::DISK);

    $this->course = Course::factory()->published()->create();
    $this->unit = Unit::factory()->for($this->course)->create();
    $this->lesson = Lesson::factory()->published()->free()->for($this->unit)->create(['homework' => '<p>Read aloud.</p>']);
    $this->user = User::factory()->create();
    $this->storeUrl = route('lessons.homework.submissions.store', [$this->course, $this->unit, $this->lesson]);
});

it('keeps a photo and a recording handed in, and shows them on the lesson page', function (string $type, UploadedFile $file) {
    $this->actingAs($this->user)->postJson($this->storeUrl, ['type' => $type, 'file' => $file])->assertOk();

    $submission = $this->user->homeworkSubmissions()->sole();

    expect($submission->type->value)->toBe($type);
    Storage::disk(HomeworkSubmission::DISK)->assertExists($submission->path);

    $this->get(route('lessons.show', [$this->course, $this->unit, $this->lesson]))
        ->assertSee(route('homework-submissions.show', $submission), false);
})->with([
    'photo' => fn () => ['image', UploadedFile::fake()->image('photo.jpg')],
    'recording' => fn () => ['audio', UploadedFile::fake()->create('recording.webm', 100, 'video/webm')],
]);

it('waits for approval once handed in, and the learner cannot mark it done', function () {
    $this->user->doneHomeworkLessons()->attach($this->lesson);

    $html = $this->actingAs($this->user)->postJson($this->storeUrl, ['type' => 'image', 'file' => UploadedFile::fake()->image('photo.jpg')])
        ->assertOk()
        ->json('html');

    expect($html)->toContain('Đã nộp, chờ thầy cô duyệt')->not->toContain('name="done"');

    expect($this->user->doneHomeworkLessons()->count())->toBe(0);
    $this->post(route('lessons.homework.update', [$this->course, $this->unit, $this->lesson]), ['done' => 1])->assertForbidden();
});

it('lets an admin approve the homework handed in', function () {
    $submission = HomeworkSubmission::factory()->for($this->user)->for($this->lesson)->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(HomeworkSubmissionsRelationManager::class, ['ownerRecord' => $this->lesson, 'pageClass' => EditLesson::class])
        ->callTableAction('approve', $submission);

    expect($this->user->doneHomeworkLessons()->pluck('lessons.id')->all())->toBe([$this->lesson->id]);
    $this->actingAs($this->user)->get(route('lessons.show', [$this->course, $this->unit, $this->lesson]))->assertSee('Đã duyệt');
});

it('takes at most 5 files of each type for a lesson', function () {
    HomeworkSubmission::factory()->count(5)->for($this->user)->for($this->lesson)->create();

    $this->actingAs($this->user)->postJson($this->storeUrl, ['type' => 'image', 'file' => UploadedFile::fake()->image('six.jpg')])
        ->assertUnprocessable();
    $this->postJson($this->storeUrl, ['type' => 'audio', 'file' => UploadedFile::fake()->create('one.webm', 10, 'audio/webm')])
        ->assertOk();

    expect($this->user->homeworkSubmissions()->count())->toBe(6);
});

it('refuses a file of the wrong kind or too large', function (string $type, UploadedFile $file) {
    $this->actingAs($this->user)->postJson($this->storeUrl, ['type' => $type, 'file' => $file])
        ->assertJsonValidationErrors('file');
})->with([
    'a document as a photo' => fn () => ['image', UploadedFile::fake()->create('essay.pdf', 10, 'application/pdf')],
    'a photo as a recording' => fn () => ['audio', UploadedFile::fake()->image('photo.jpg')],
    'over 2 MB' => fn () => ['image', UploadedFile::fake()->image('big.jpg')->size(2049)],
]);

it('takes no homework from a guest or for a lesson without any', function () {
    $file = ['type' => 'image', 'file' => UploadedFile::fake()->image('photo.jpg')];

    $this->postJson($this->storeUrl, $file)->assertUnauthorized();

    $this->lesson->update(['homework' => null]);
    $this->actingAs($this->user)->postJson($this->storeUrl, $file)->assertNotFound();
});

it('lets only the learner and an admin open or delete a submission', function () {
    $submission = HomeworkSubmission::factory()->for($this->user)->for($this->lesson)->create();
    Storage::disk(HomeworkSubmission::DISK)->put($submission->path, 'image');
    $url = route('homework-submissions.show', $submission);

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->deleteJson($url)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();

    $this->actingAs($this->user)->deleteJson($url)->assertOk();

    $this->assertModelMissing($submission);
    Storage::disk(HomeworkSubmission::DISK)->assertMissing($submission->path);
});

it('lists the submissions of the lesson in the admin panel', function () {
    $this->actingAs(User::factory()->admin()->create());
    $submission = HomeworkSubmission::factory()->for($this->lesson)->create(['type' => HomeworkSubmissionType::Audio]);
    $other = HomeworkSubmission::factory()->create();

    Livewire::test(HomeworkSubmissionsRelationManager::class, ['ownerRecord' => $this->lesson, 'pageClass' => EditLesson::class])
        ->assertCanSeeTableRecords([$submission])
        ->assertCanNotSeeTableRecords([$other]);
});

it('manages the homework handed in across lessons, one row for each learner and lesson', function () {
    $this->actingAs(User::factory()->admin()->create());
    [$first, $latest] = HomeworkSubmission::factory()->count(2)->for($this->user)->for($this->lesson)->create()->all();
    $other = HomeworkSubmission::factory()->create();
    $other->approve();

    $page = Livewire::test(ManageHomework::class)
        ->assertCanSeeTableRecords([$latest, $other])
        ->assertCanNotSeeTableRecords([$first])
        ->filterTable('approval', false)
        ->assertCanSeeTableRecords([$latest])
        ->assertCanNotSeeTableRecords([$other])
        ->callTableAction('approve', $latest);

    expect($this->user->doneHomeworkLessons()->pluck('lessons.id')->all())->toBe([$this->lesson->id]);

    $page->resetTableFilters()->callTableAction('remove', $latest);

    $this->assertModelMissing($first);
    $this->assertModelMissing($latest);
    expect($this->user->doneHomeworkLessons()->count())->toBe(0);
});

it('waits for approval when the learner says the homework was handed to the teacher directly', function () {
    $html = $this->actingAs($this->user)->postJson($this->storeUrl, ['type' => 'manual'])->assertOk()->json('html');

    expect($html)->toContain('Đã nộp, chờ thầy cô duyệt')->not->toContain('data-homework-manual')
        ->and($this->user->homeworkSubmissions()->sole()->path)->toBeNull();

    $this->postJson($this->storeUrl, ['type' => 'manual'])->assertUnprocessable();

    $this->deleteJson(route('homework-submissions.destroy', $this->user->homeworkSubmissions()->sole()))->assertOk();

    expect($this->user->homeworkSubmissions()->count())->toBe(0);
});
