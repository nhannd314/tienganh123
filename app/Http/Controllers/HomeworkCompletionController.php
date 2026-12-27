<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeworkCompletionController extends Controller
{
    /**
     * Tick or untick the homework of a lesson as done by the signed-in learner.
     */
    public function __invoke(Request $request, Course $course, Unit $unit, Lesson $lesson): RedirectResponse
    {
        $request->validate(['done' => ['required', 'boolean']]);

        abort_if($lesson->homework_html === '', 404);
        // Homework handed in here is done when the teacher approves it, not when the learner says so.
        abort_if($request->user()->homeworkSubmissions()->where('lesson_id', $lesson->id)->exists(), 403);

        $done = $request->user()->doneHomeworkLessons();

        $request->boolean('done') ? $done->syncWithoutDetaching([$lesson->id]) : $done->detach($lesson->id);

        return redirect()->to(route('lessons.show', [$course, $unit, $lesson]).'#homework');
    }
}
