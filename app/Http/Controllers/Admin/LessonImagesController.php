<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLessonImageAudioRequest;
use App\Http\Requests\Admin\StoreLessonImageRequest;
use App\Http\Requests\Admin\UpdateLessonImageAudioRequest;
use App\Models\Lesson;
use App\Models\LessonImage;
use App\Models\LessonImageAudio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The page to add pictures to a lesson and pin audio files on them: click a point of a picture, pick an audio file and it is
 * saved with that point (see resources/js/lesson-image-editor.js). Pins can be dragged to move them. Opened from the lesson in
 * the Filament panel.
 */
class LessonImagesController extends Controller
{
    public function index(Lesson $lesson): View
    {
        $lesson->load(['unit.course', 'images.audios']);

        return view('admin.lesson-images.index', [
            'lesson' => $lesson,
            'images' => $lesson->images->map(fn (LessonImage $image): array => [
                'id' => $image->id,
                'imageUrl' => $image->image_url,
                'storeAudioUrl' => route('admin.lesson-images.audios.store', [$lesson, $image]),
                'audios' => $image->audios->map(fn (LessonImageAudio $audio): array => $this->audioPayload($lesson, $image, $audio))->all(),
            ])->all(),
        ]);
    }

    /**
     * Add the uploaded pictures after the ones the lesson already has, in the order they were picked.
     */
    public function store(StoreLessonImageRequest $request, Lesson $lesson): RedirectResponse
    {
        $sortOrder = (int) $lesson->images()->max('sort_order');

        foreach ($request->file('images') as $file) {
            /** @var UploadedFile $file */
            $lesson->images()->create([
                'image' => $file->store('lesson-images', 'public'),
                'sort_order' => ++$sortOrder,
            ]);
        }

        return redirect()->route('admin.lesson-images.index', $lesson)->with('status', 'Đã thêm ảnh.');
    }

    /**
     * Remove a picture with the audio files pinned on it, from the database and from the disk.
     */
    public function destroy(Lesson $lesson, LessonImage $image): RedirectResponse
    {
        Storage::disk('public')->delete([$image->image, ...$image->audios()->pluck('audio')->all()]);

        $image->delete();

        return redirect()->route('admin.lesson-images.index', $lesson)->with('status', 'Đã xóa ảnh.');
    }

    /**
     * Pin an uploaded audio file on the picture at the clicked point and answer with the pin to show.
     */
    public function storeAudio(StoreLessonImageAudioRequest $request, Lesson $lesson, LessonImage $image): JsonResponse
    {
        $this->ensureImageOf($lesson, $image);

        $audio = $image->audios()->create([
            'audio' => $request->file('audio')->store('lesson-images/audio', 'public'),
            'x' => round((float) $request->validated('x'), 4),
            'y' => round((float) $request->validated('y'), 4),
            'sort_order' => (int) $image->audios()->max('sort_order') + 1,
        ]);

        return response()->json($this->audioPayload($lesson, $image, $audio));
    }

    /**
     * Move a pin to the point it was dragged to.
     */
    public function updateAudio(UpdateLessonImageAudioRequest $request, Lesson $lesson, LessonImage $image, LessonImageAudio $audio): JsonResponse
    {
        $this->ensureAudioOf($lesson, $image, $audio);

        $audio->update([
            'x' => round((float) $request->validated('x'), 4),
            'y' => round((float) $request->validated('y'), 4),
        ]);

        return response()->json($this->audioPayload($lesson, $image, $audio));
    }

    public function destroyAudio(Lesson $lesson, LessonImage $image, LessonImageAudio $audio): Response
    {
        $this->ensureAudioOf($lesson, $image, $audio);

        Storage::disk('public')->delete($audio->audio);
        $audio->delete();

        return response()->noContent();
    }

    /**
     * The audio routes are not scope-bound (the relation `audios` is not the plural Laravel guesses from `{audio}`), so the
     * chain lesson → image → audio is checked here.
     */
    private function ensureImageOf(Lesson $lesson, LessonImage $image): void
    {
        abort_unless($image->lesson_id === $lesson->id, 404);
    }

    private function ensureAudioOf(Lesson $lesson, LessonImage $image, LessonImageAudio $audio): void
    {
        $this->ensureImageOf($lesson, $image);

        abort_unless($audio->lesson_image_id === $image->id, 404);
    }

    /**
     * @return array{id: int, x: float, y: float, audioUrl: string|null, updateUrl: string, deleteUrl: string}
     */
    private function audioPayload(Lesson $lesson, LessonImage $image, LessonImageAudio $audio): array
    {
        return [
            'id' => $audio->id,
            'x' => $audio->x,
            'y' => $audio->y,
            'audioUrl' => $audio->audio_url,
            'updateUrl' => route('admin.lesson-images.audios.update', [$lesson, $image, $audio]),
            'deleteUrl' => route('admin.lesson-images.audios.destroy', [$lesson, $image, $audio]),
        ];
    }
}
