<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonScore;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LessonLearnersController extends Controller
{
    /**
     * Show the learning results of every learner who scored in a published lesson, best first, in one table per classroom (the learners without a classroom in the last one).
     */
    public function __invoke(Request $request, Course $course, Unit $unit, Lesson $lesson): View
    {
        abort_unless($course->is_published && $lesson->is_published, 404);

        $scores = $lesson->scores()
            ->whereHas('user')
            ->with('user.classroom')
            ->orderByDesc('score')
            ->orderBy('id')
            ->get();

        $groups = $scores
            ->groupBy(fn (LessonScore $score): int => $score->user->classroom_id ?? 0)
            ->sortBy(fn (Collection $group, int $classroomId): array => [$classroomId === 0, mb_strtolower($group->first()->user->classroom?->name ?? '')])
            ->map(fn (Collection $group): array => [
                'classroom' => $group->first()->user->classroom?->name,
                'classroomStyle' => $group->first()->user->classroom?->badgeStyle(),
                'learners' => $group->map(function (LessonScore $score) use ($lesson): array {
                    $progress = $lesson->reviewProgress($score->user);

                    return [
                        'name' => $score->user->name,
                        'percent' => $score->percent,
                        'points' => $score->score,
                        'correct' => $progress['correct'],
                        'wrong' => $progress['wrong'],
                        'pronunciation' => $progress['pronunciation'],
                        'seconds' => $progress['seconds'],
                    ];
                })->values(),
            ])
            ->values();

        return view('lessons.learners', [
            'course' => $course,
            'unit' => $unit,
            'lesson' => $lesson,
            'groups' => $groups,
        ]);
    }
}
