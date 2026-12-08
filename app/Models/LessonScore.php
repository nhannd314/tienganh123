<?php

namespace App\Models;

use Database\Factories\LessonScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The best score a user reached in a lesson, and the review percent (parts completed) they had then.
 */
#[Fillable(['lesson_id', 'user_id', 'score', 'percent'])]
class LessonScore extends Model
{
    /** @use HasFactory<LessonScoreFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'percent' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to the scores that count in the total of a learner: those of published lessons of published courses.
     */
    #[Scope]
    protected function onPublishedLessons(Builder $query): Builder
    {
        return $query->whereIn('lesson_id', Lesson::query()
            ->published()
            ->whereHas('unit', fn (Builder $unit) => $unit->whereHas('course', fn (Builder $course) => $course->published()))
            ->select('lessons.id'));
    }
}
