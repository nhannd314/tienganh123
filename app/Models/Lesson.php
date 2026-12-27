<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\AudioBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\FileBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\VideoBlock;
use App\Filament\Forms\Components\RichEditor\RichContentCustomBlocks\YoutubeVideoBlock;
use App\Models\Concerns\HasSlug;
use App\Services\AdvancedReviewContent;
use App\Services\LessonScoreCalculator;
use Database\Factories\LessonFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'unit_id',
    'sentence_set_id',
    'title',
    'slug',
    'description',
    'passage',
    'passage_audio',
    'content',
    'homework',
    'attachments',
    'sort_order',
    'is_free',
    'is_published',
])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory, HasSlug, SoftDeletes;

    /**
     * Parts of the basic lesson review, which every lesson has, and the most questions one part asks. The advanced parts
     * (8 to 11) count in the progress of a lesson only when it has what they are made of (see reviewSteps).
     */
    public const REVIEW_PARTS = 6;

    /**
     * The review progress, in percent, a user needs to play the games of the lesson (see EnsureLessonGamesUnlocked).
     */
    public const GAMES_UNLOCK_PERCENT = 80;

    /**
     * The shame board (see shameBoard) shows once this share of a classroom, in percent, has started the lesson, and lists
     * the learners whose progress is under SHAME_BELOW_PERCENT.
     */
    public const SHAME_MIN_STUDIED_PERCENT = 50;

    public const SHAME_BELOW_PERCENT = 30;

    /**
     * The review parts in which words are read aloud and scored out of 10.
     *
     * @var list<int>
     */
    public const PRONUNCIATION_STEPS = [5, 6, 10];

    /**
     * Slugs are unique within the parent unit_id.
     *
     * @return list<string>
     */
    protected function slugScopeColumns(): array
    {
        return ['unit_id'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'sort_order' => 'integer',
            'is_free' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<SentenceSet, $this>
     */
    public function sentenceSet(): BelongsTo
    {
        return $this->belongsTo(SentenceSet::class);
    }

    /**
     * The pictures of the lesson, each with audio clips pinned on it, in the order they are shown.
     *
     * @return HasMany<LessonImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(LessonImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<LessonReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(LessonReview::class);
    }

    /**
     * @return BelongsToMany<Vocabulary, $this>
     */
    public function vocabularies(): BelongsToMany
    {
        return $this->belongsToMany(Vocabulary::class)
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * @return BelongsToMany<FlashcardSet, $this>
     */
    public function flashcardSets(): BelongsToMany
    {
        return $this->belongsToMany(FlashcardSet::class)
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * The word scenes (pictures whose objects play their word when clicked) shown under the flashcards. The relationship is left
     * unordered as the form's select queries it without the pivot table; the lesson page orders them by when they were added.
     *
     * @return BelongsToMany<WordScene, $this>
     */
    public function wordScenes(): BelongsToMany
    {
        return $this->belongsToMany(WordScene::class)->withTimestamps();
    }

    /**
     * New words of the lesson: the words of its vocabularies, in vocabulary order then word order, without repeats.
     *
     * @return Attribute<Collection<int, Word>, never>
     */
    protected function words(): Attribute
    {
        return Attribute::get(fn (): Collection => $this->vocabularies()
            ->with('words')
            ->get()
            ->flatMap(fn (Vocabulary $vocabulary): Collection => $vocabulary->words)
            ->unique('id')
            ->values())->withoutObjectCaching();
    }

    /**
     * The words a review asks about: all the words that have at least one meaning.
     *
     * @return Collection<int, Word>
     */
    public function reviewWords(): Collection
    {
        return $this->words
            ->filter(fn (Word $word): bool => $word->meaningLabels() !== [])
            ->values();
    }

    /**
     * The example sentence as it is read aloud: without the backticks that mark its words, e.g. "I have an `apple`.".
     */
    public static function spokenSentence(string $sentence): string
    {
        return str_replace('`', '', $sentence);
    }

    /**
     * The example sentence cut into plain text and the words marked with backticks, in order.
     *
     * @return list<array{text: string, isMarked: bool}>
     */
    public static function sentenceSegments(string $sentence): array
    {
        $pieces = preg_split('/(`[^`]+`)/u', $sentence, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        return array_map(
            fn (string $piece): array => preg_match('/^`([^`]+)`$/u', $piece, $match)
                ? ['text' => $match[1], 'isMarked' => true]
                : ['text' => str_replace('`', '', $piece), 'isMarked' => false],
            $pieces,
        );
    }

    /**
     * The parts the review of this lesson has: the basic ones, and each advanced part the lesson has questions for
     * (8: sentences with a translation, 9 and 10: sentences, 11: a passage with marked words).
     *
     * @return list<int>
     */
    public function reviewSteps(): array
    {
        return array_keys($this->reviewQuestionCounts(false));
    }

    /**
     * How many questions each part of the review asks, by part: the words of the lesson in the basic parts, its sentences or
     * paragraphs in the advanced ones, which the lesson leaves out when it has none. `$withWords` false skips counting
     * the words, for when only the parts matter.
     *
     * @return array<int, int>
     */
    public function reviewQuestionCounts(bool $withWords = true): array
    {
        $content = app(AdvancedReviewContent::class);
        $sentences = count($content->writingSentences($this, false));
        $counts = array_fill_keys(range(1, self::REVIEW_PARTS), $withWords ? $this->reviewWords()->count() : 0) + array_filter([
            8 => count($content->writingSentences($this, true)),
            9 => $sentences,
            10 => $sentences,
            11 => count($content->passageBlanks($this)),
        ]);

        return $counts;
    }

    /**
     * Progress of the user over the whole review: completed parts out of all parts, answered questions out of the
     * questions of every part, and the time spent. The answers count once per part, with its latest attempt; a part
     * is completed once an attempt at it passed (see LessonReview::isPassed), even if a later one did not.
     *
     * `pronunciation` is the average of the average scores out of 10 of the reading parts 5, 6 and 10 that were played (their latest attempts), 0 when none was.
     *
     * `pronunciationWords` is the number of words and sentences read in those parts.
     *
     * @return array{percent: int, completedParts: int, parts: int, done: int, correct: int, wrong: int, total: int, seconds: int, pronunciation: float, pronunciationWords: int}
     */
    public function reviewProgress(User $user): array
    {
        $counts = $this->reviewQuestionCounts();
        $attempts = $this->reviews()->where('user_id', $user->id)->whereIn('step', array_keys($counts))->orderByDesc('id')->get();
        $latest = $attempts->unique('step');
        $completedParts = $attempts->filter(fn (LessonReview $review): bool => $review->isPassed())->unique('step')->count();
        $done = (int) $latest->sum('total');
        $correct = (int) $latest->sum('correct');

        $pronunciationScores = $latest
            ->whereIn('step', self::PRONUNCIATION_STEPS)
            ->map(fn (LessonReview $review): float => collect(array_column($review->answers ?? [], 'selected'))->map(fn ($score): float => (float) $score)->avg() ?? 0.0);

        return [
            'percent' => self::reviewPercent($completedParts, count($counts)),
            'completedParts' => $completedParts,
            'parts' => count($counts),
            'done' => $done,
            'correct' => $correct,
            'wrong' => $done - $correct,
            'total' => array_sum($counts),
            'seconds' => (int) $latest->sum('duration_seconds'),
            'pronunciation' => $pronunciationScores->isEmpty() ? 0.0 : round($pronunciationScores->avg(), 1),
            'pronunciationWords' => (int) $latest->whereIn('step', self::PRONUNCIATION_STEPS)->sum('total'),
        ];
    }

    /**
     * @return HasMany<LessonScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(LessonScore::class);
    }

    /**
     * Work out the score of the user in the lesson (see LessonScoreCalculator) and keep it when it beats their best.
     * The review percent is always brought up to date, even when the score is not a new best: a completed part stays
     * completed, so the progress of the learner never goes back.
     */
    public function recordScore(User $user): LessonScore
    {
        $progress = $this->reviewProgress($user);
        $score = (new LessonScoreCalculator)->calculate($progress)['score'];
        $best = $this->scores()->firstWhere('user_id', $user->id);

        if ($best === null) {
            return $this->scores()->create(['user_id' => $user->id, 'score' => $score, 'percent' => $progress['percent']]);
        }

        $best->update([
            'score' => max($score, $best->score),
            'percent' => $progress['percent'],
        ]);

        return $best;
    }

    /**
     * The best score of the user in the lesson, their rank among the learners who scored, and how many scored.
     *
     * @return array{score: int, rank: int|null, learners: int}
     */
    public function standingOf(User $user): array
    {
        $mine = $this->scores()->firstWhere('user_id', $user->id);

        return [
            'score' => $mine?->score ?? 0,
            'rank' => $mine ? $this->scores()->whereHas('user')->where('score', '>', $mine->score)->count() + 1 : null,
            'learners' => $this->scores()->whereHas('user')->count(),
        ];
    }

    /**
     * The learners with the best scores in the lesson, best first (ties go to whoever scored first). A score of 0 is left out.
     *
     * @return Collection<int, LessonScore>
     */
    public function topScores(int $limit = 10): Collection
    {
        return $this->scores()->whereHas('user')->with('user.classroom')->where('score', '>', 0)->orderByDesc('score')->orderBy('id')->limit($limit)->get();
    }

    /**
     * The "shame board" of the lesson, open to everyone like the top 10: the learners of the classrooms that have started
     * the lesson, whose progress in it is under SHAME_BELOW_PERCENT, the furthest behind first (the reverse of topScores()).
     * A classroom counts only when at least SHAME_MIN_STUDIED_PERCENT of its learners have started the lesson (they have a
     * score in it), so a lesson most of a class has not opened yet shames nobody in it.
     *
     * @return Collection<int, array{name: string, classroom: string, points: int, progress: int}>
     */
    public function shameBoard(int $limit = 10): Collection
    {
        $learners = User::query()
            ->with('classroom:id,name')
            ->whereNotNull('classroom_id')
            ->where('role', '!=', UserRole::Admin)
            ->get(['id', 'name', 'classroom_id']);

        $scores = $this->scores()->whereIn('user_id', $learners->modelKeys())->get()->keyBy('user_id');

        return $learners
            ->groupBy('classroom_id')
            ->filter(fn (Collection $classroom): bool => $classroom->filter(fn (User $learner): bool => $scores->has($learner->id))->count() * 100 >= $classroom->count() * self::SHAME_MIN_STUDIED_PERCENT)
            ->flatten()
            ->map(fn (User $learner): array => [
                'id' => $learner->id,
                'name' => $learner->name,
                'classroom' => $learner->classroom->name,
                'classroomStyle' => $learner->classroom->badgeStyle(),
                'points' => $scores->get($learner->id)?->score ?? 0,
                'progress' => $scores->get($learner->id)?->percent ?? 0,
            ])
            ->filter(fn (array $learner): bool => $learner['progress'] < self::SHAME_BELOW_PERCENT)
            ->sortBy([['points', 'asc'], ['progress', 'asc'], ['id', 'desc']])
            ->take($limit)
            ->map(fn (array $learner): array => Arr::only($learner, ['name', 'classroom', 'points', 'progress']))
            ->values();
    }

    /**
     * The review percent (as in reviewProgress) of the user for each of the lessons, keyed by lesson id, in one query.
     * A lesson without a completed part is left out.
     *
     * @param  iterable<int>  $lessonIds
     * @return Collection<int, int>
     */
    public static function reviewPercentsFor(User $user, iterable $lessonIds): Collection
    {
        $passedSteps = LessonReview::query()
            ->passed()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->distinct()
            ->get(['lesson_id', 'step'])
            ->groupBy('lesson_id');

        $lessons = self::query()->with('sentenceSet.sentences')->findMany($passedSteps->keys())->keyBy('id');

        return $passedSteps->map(function (Collection $reviews, int $lessonId) use ($lessons): int {
            $steps = $lessons->get($lessonId)?->reviewSteps() ?? range(1, self::REVIEW_PARTS);

            return self::reviewPercent($reviews->whereIn('step', $steps)->count(), count($steps));
        });
    }

    /**
     * The share of the review parts finished, in percent.
     */
    private static function reviewPercent(int $completedParts, int $parts): int
    {
        return (int) round($completedParts / $parts * 100);
    }

    /**
     * @return HasMany<HomeworkSubmission, $this>
     */
    public function homeworkSubmissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    /**
     * The homework (a rich editor document) as HTML, empty when nothing was written in it.
     *
     * @return Attribute<string, never>
     */
    protected function homeworkHtml(): Attribute
    {
        return Attribute::get(function (): string {
            $html = blank($this->homework) ? '' : RichContentRenderer::make($this->homework)
                ->customBlocks([FileBlock::class, YoutubeVideoBlock::class, VideoBlock::class, AudioBlock::class])
                ->fileAttachmentsDisk('public')
                ->fileAttachmentsVisibility('public')
                ->toHtml();

            return blank(trim(str_replace("\u{A0}", ' ', html_entity_decode(strip_tags($html, '<img><video><audio><iframe><hr>'))))) ? '' : $html;
        });
    }

    /**
     * Public URL of the passage audio stored on the public disk, or null when absent.
     *
     * @return Attribute<string|null, never>
     */
    protected function passageAudioUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->passage_audio ? Storage::disk('public')->url($this->passage_audio) : null);
    }

    /**
     * The privacy-friendly embed URL of a YouTube link (watch, share, shorts, live or embed form), or null when it is not one.
     */
    public static function youtubeEmbedUrl(?string $url): ?string
    {
        $pattern = '~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~i';

        return preg_match($pattern, trim($url ?? ''), $match) ? 'https://www.youtube-nocookie.com/embed/'.$match[1] : null;
    }

    /**
     * Scope a query to only include published lessons.
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Scope a query to only include free lessons.
     */
    #[Scope]
    protected function free(Builder $query): Builder
    {
        return $query->where('is_free', true);
    }
}
