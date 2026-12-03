<?php

use App\Models\Lesson;
use App\Models\LessonImage;
use App\Models\LessonImageAudio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('keeps the lesson images pages for admins', function () {
    $image = LessonImage::factory()->create();
    $lesson = $image->lesson;

    $this->get(route('admin.lesson-images.index', $lesson))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());

    $this->get(route('admin.lesson-images.index', $lesson))->assertForbidden();
    $this->post(route('admin.lesson-images.store', $lesson), ['images' => [UploadedFile::fake()->image('a.png')]])->assertForbidden();
    $this->postJson(route('admin.lesson-images.audios.store', [$lesson, $image]), ['x' => 0.5, 'y' => 0.5])->assertForbidden();

    expect(LessonImage::count())->toBe(1);
});

describe('as an admin', function () {
    beforeEach(function () {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    });

    it('adds several pictures to a lesson after the ones it has, then lists them in the editor', function () {
        $lesson = Lesson::factory()->create();
        LessonImage::factory()->for($lesson)->create(['sort_order' => 3]);

        $this->post(route('admin.lesson-images.store', $lesson), [
            'images' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.jpg')],
        ])->assertRedirect(route('admin.lesson-images.index', $lesson));

        $added = $lesson->images()->where('sort_order', '>', 3)->get();

        expect($added->pluck('sort_order')->all())->toBe([4, 5]);
        $added->each(fn (LessonImage $image) => Storage::disk('public')->assertExists($image->image));

        $this->get(route('admin.lesson-images.index', $lesson))
            ->assertOk()
            ->assertSee('data-lesson-image-editor', false)
            ->assertSee($added->first()->image_url);
    });

    it('requires a picture and refuses a file that is not one', function () {
        $lesson = Lesson::factory()->create();

        $this->post(route('admin.lesson-images.store', $lesson), [])
            ->assertSessionHasErrors(['images' => 'Hãy chọn ít nhất một ảnh.']);
        $this->post(route('admin.lesson-images.store', $lesson), ['images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors(['images.0' => 'Tệp phải là ảnh.']);

        expect($lesson->images()->count())->toBe(0);
    });

    it('removes a picture with its pinned audio, from the disk too', function () {
        $image = LessonImage::factory()->create(['image' => 'lesson-images/a.png']);
        $audio = LessonImageAudio::factory()->for($image)->create(['audio' => 'lesson-images/audio/a.mp3']);
        Storage::disk('public')->put($image->image, 'image');
        Storage::disk('public')->put($audio->audio, 'audio');

        $this->delete(route('admin.lesson-images.destroy', [$image->lesson, $image]))->assertRedirect();

        expect(LessonImage::count())->toBe(0)->and(LessonImageAudio::count())->toBe(0);
        Storage::disk('public')->assertMissing(['lesson-images/a.png', 'lesson-images/audio/a.mp3']);
    });

    it('pins an uploaded audio file at the clicked point of the picture', function () {
        $image = LessonImage::factory()->create();

        $this->post(route('admin.lesson-images.audios.store', [$image->lesson, $image]), [
            'audio' => UploadedFile::fake()->create('lion.mp3', 100, 'audio/mpeg'),
            'x' => 0.123456,
            'y' => 0.9,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('x', 0.1235)
            ->assertJsonPath('y', 0.9);

        $audio = $image->audios()->sole();

        Storage::disk('public')->assertExists($audio->audio);
        expect($audio->sort_order)->toBe(1);
    });

    it('refuses a pin without an audio file, with a file that is not audio or outside the picture', function () {
        $image = LessonImage::factory()->create();
        $url = route('admin.lesson-images.audios.store', [$image->lesson, $image]);

        $this->postJson($url, ['x' => 0.5, 'y' => 0.5])
            ->assertJsonValidationErrors(['audio' => 'Hãy chọn một file audio.']);
        $this->postJson($url, ['audio' => UploadedFile::fake()->image('a.png'), 'x' => 1.5, 'y' => -0.1])
            ->assertJsonValidationErrors(['audio' => 'File phải là audio MP3, M4A, WAV, OGG hoặc WebM.', 'x', 'y']);

        expect($image->audios()->count())->toBe(0);
    });

    it('moves a pin', function () {
        $audio = LessonImageAudio::factory()->create(['x' => 0.1, 'y' => 0.1]);
        $image = $audio->lessonImage;

        $this->putJson(route('admin.lesson-images.audios.update', [$image->lesson, $image, $audio]), ['x' => 0.7, 'y' => 0.3])
            ->assertOk()
            ->assertJsonPath('x', 0.7);

        expect($audio->fresh())->x->toBe(0.7)->y->toBe(0.3);
    });

    it('removes a pin and its file', function () {
        $audio = LessonImageAudio::factory()->create(['audio' => 'lesson-images/audio/a.mp3']);
        $image = $audio->lessonImage;
        Storage::disk('public')->put($audio->audio, 'audio');

        $this->deleteJson(route('admin.lesson-images.audios.destroy', [$image->lesson, $image, $audio]))->assertNoContent();

        expect(LessonImageAudio::count())->toBe(0);
        Storage::disk('public')->assertMissing('lesson-images/audio/a.mp3');
    });

    it('only reaches a picture through its lesson and a pin through its picture', function () {
        $audio = LessonImageAudio::factory()->create();
        $image = $audio->lessonImage;
        $otherLesson = Lesson::factory()->create();
        $otherImage = LessonImage::factory()->for($image->lesson)->create();

        $this->delete(route('admin.lesson-images.destroy', [$otherLesson, $image]))->assertNotFound();
        $this->postJson(route('admin.lesson-images.audios.store', [$otherLesson, $image]), [
            'audio' => UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg'), 'x' => 0.5, 'y' => 0.5,
        ])->assertNotFound();
        $this->putJson(route('admin.lesson-images.audios.update', [$image->lesson, $otherImage, $audio]), ['x' => 0.5, 'y' => 0.5])->assertNotFound();
        $this->deleteJson(route('admin.lesson-images.audios.destroy', [$otherLesson, $image, $audio]))->assertNotFound();

        expect(LessonImage::count())->toBe(2)->and(LessonImageAudio::count())->toBe(1);
    });
});
