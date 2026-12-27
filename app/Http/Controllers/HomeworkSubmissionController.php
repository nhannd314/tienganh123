<?php

namespace App\Http\Controllers;

use App\Enums\HomeworkSubmissionType;
use App\Http\Requests\StoreHomeworkSubmissionRequest;
use App\Models\Course;
use App\Models\HomeworkSubmission;
use App\Models\Lesson;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The recordings and photos learners hand in as homework on the lesson page, or their word that they handed it to the
 * teacher directly (see resources/js/homework.js).
 */
class HomeworkSubmissionController extends Controller
{
    public function store(StoreHomeworkSubmissionRequest $request, Course $course, Unit $unit, Lesson $lesson): JsonResponse
    {
        abort_if($lesson->homework_html === '', 404);

        $user = $request->user();
        $type = $request->enum('type', HomeworkSubmissionType::class);

        $isStored = DB::transaction(function () use ($request, $user, $lesson, $type): bool {
            // Locks the learner, so two uploads at once cannot both take the last place.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $limit = $type === HomeworkSubmissionType::Manual ? 1 : HomeworkSubmission::MAX_PER_TYPE;

            if ($user->homeworkSubmissions()->where('lesson_id', $lesson->id)->where('type', $type)->count() >= $limit) {
                return false;
            }

            $user->homeworkSubmissions()->create([
                'lesson_id' => $lesson->id,
                'type' => $type,
                'path' => $type === HomeworkSubmissionType::Manual ? null : $request->file('file')->store("homework-submissions/{$lesson->id}/{$user->id}", HomeworkSubmission::DISK),
            ]);

            // What was just handed in waits for the teacher, even if the homework was done before.
            $user->doneHomeworkLessons()->detach($lesson->id);

            return true;
        });

        if (! $isStored) {
            return response()->json(['message' => $type === HomeworkSubmissionType::Manual ? 'Bạn đã báo nộp bài này rồi.' : 'Bạn đã nộp đủ '.HomeworkSubmission::MAX_PER_TYPE.' file loại này.'], 422);
        }

        return $this->list($user, $lesson);
    }

    public function show(HomeworkSubmission $submission): StreamedResponse
    {
        abort_unless($submission->path !== null && Storage::disk(HomeworkSubmission::DISK)->exists($submission->path), 404);

        return Storage::disk(HomeworkSubmission::DISK)->response($submission->path);
    }

    public function destroy(HomeworkSubmission $submission): JsonResponse
    {
        $submission->delete();

        return $this->list($submission->user, $submission->lesson()->withTrashed()->firstOrFail());
    }

    /**
     * The files of the learner for the lesson, rendered again for the page to swap in.
     */
    private function list(User $user, Lesson $lesson): JsonResponse
    {
        return response()->json([
            'html' => view('lessons.homework-submissions', [
                'lesson' => $lesson,
                'submissions' => $user->homeworkSubmissionsFor($lesson),
                'isDone' => $user->doneHomeworkLessons()->whereKey($lesson->id)->exists(),
            ])->render(),
        ]);
    }
}
