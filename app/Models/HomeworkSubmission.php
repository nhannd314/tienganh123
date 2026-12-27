<?php

namespace App\Models;

use App\Enums\HomeworkSubmissionType;
use Database\Factories\HomeworkSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A recording or a photo a learner handed in as the homework of a lesson. The file is on the private disk: only the learner
 * and an admin open it (see HomeworkSubmissionPolicy).
 */
#[Fillable(['user_id', 'lesson_id', 'type', 'path'])]
class HomeworkSubmission extends Model
{
    /** @use HasFactory<HomeworkSubmissionFactory> */
    use HasFactory;

    public const DISK = 'local';

    /**
     * The most files of each type a learner hands in for one lesson.
     */
    public const MAX_PER_TYPE = 5;

    /**
     * Approve the homework the learner handed in for the lesson, all its files at once.
     */
    public function approve(): void
    {
        $this->user->doneHomeworkLessons()->syncWithoutDetaching([$this->lesson_id]);
    }

    public function unapprove(): void
    {
        $this->user->doneHomeworkLessons()->detach($this->lesson_id);
    }

    /**
     * Adds `is_approved`: whether the homework this file belongs to is approved.
     *
     * @param  Builder<HomeworkSubmission>  $query
     */
    #[Scope]
    protected function withApproval(Builder $query): void
    {
        $query->addSelect(['is_approved' => self::completion()->selectRaw('count(*)')])->withCasts(['is_approved' => 'boolean']);
    }

    /**
     * @param  Builder<HomeworkSubmission>  $query
     */
    #[Scope]
    protected function approved(Builder $query, bool $isApproved = true): void
    {
        $query->whereExists(self::completion(), not: ! $isApproved);
    }

    /**
     * The row that says the homework of a submission is done.
     */
    private static function completion(): QueryBuilder
    {
        return DB::table('homework_completions')
            ->whereColumn('homework_completions.user_id', 'homework_submissions.user_id')
            ->whereColumn('homework_completions.lesson_id', 'homework_submissions.lesson_id');
    }

    /**
     * One file of each learner and lesson, the latest, to list the homework handed in rather than its files.
     *
     * @param  Builder<HomeworkSubmission>  $query
     */
    #[Scope]
    protected function latestOfEachHomework(Builder $query): void
    {
        $query->whereIn('homework_submissions.id', self::query()->selectRaw('max(id)')->groupBy('user_id', 'lesson_id'));
    }

    /**
     * Every file handed in as the same homework as this one, oldest first.
     *
     * @return Collection<int, HomeworkSubmission>
     */
    public function homeworkFiles(): Collection
    {
        return self::query()->where('user_id', $this->user_id)->where('lesson_id', $this->lesson_id)->orderBy('id')->get();
    }

    protected static function booted(): void
    {
        static::deleted(function (self $submission): void {
            if ($submission->path !== null) {
                Storage::disk(self::DISK)->delete($submission->path);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => HomeworkSubmissionType::class];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
