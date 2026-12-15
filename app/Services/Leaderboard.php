<?php

namespace App\Services;

use App\Events\LearnerAchieved;
use App\Models\LessonScore;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The BXH: the top learners by the total of their best scores over all the published lessons (see the x-leaderboard
 * component). It is cached for CACHE_SECONDS, and refreshed at once when a new best score changes it.
 */
class Leaderboard
{
    public const CACHE_KEY = 'leaderboard';

    public const CACHE_SECONDS = 300;

    private const SIZE = 10;

    /**
     * The top learners, best first, from the cache.
     *
     * @return list<array{userId: int, name: string, classroom: string|null, avatarUrl: string|null, points: int}>
     */
    public function top(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => $this->compute());
    }

    /**
     * The points of the user in the BXH: the total of their best scores over all the published lessons.
     */
    public function pointsOf(User $user): int
    {
        return (int) LessonScore::query()->onPublishedLessons()->where('user_id', $user->id)->sum('score');
    }

    /**
     * The 1-based rank of the user among all the learners with points, ordered like the BXH but not limited to its top,
     * or null when the user has no point.
     */
    public function standingOf(User $user): ?int
    {
        $points = $this->pointsOf($user);

        if ($points === 0) {
            return null;
        }

        $ahead = LessonScore::query()
            ->onPublishedLessons()
            ->whereHas('user')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('sum(score) > ? or (sum(score) = ? and user_id < ?)', [$points, $points, $user->id]);

        return DB::query()->fromSub($ahead, 'ahead')->count() + 1;
    }

    /**
     * How many learners have points, so are ranked (see standingOf).
     */
    public function rankedCount(): int
    {
        $ranked = LessonScore::query()
            ->onPublishedLessons()
            ->whereHas('user')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('sum(score) > 0');

        return DB::query()->fromSub($ranked, 'ranked')->count();
    }

    /**
     * Work the BXH out again after the user beat their best score: when it changed, put it in the cache, and when the user
     * climbed (or came in), announce it (see LearnerAchieved::leaderboardRank). `$before` is the BXH as top() gave it before
     * the new score was saved: an expired cache read after saving would already hold that score, and hide the climb.
     *
     * @param  list<array{userId: int, name: string, classroom: string|null, avatarUrl: string|null, points: int}>  $before
     */
    public function refreshAfterScoreOf(User $user, array $before): void
    {
        $after = $this->compute();

        if ($after === $before) {
            return;
        }

        Cache::put(self::CACHE_KEY, $after, self::CACHE_SECONDS);

        $rankBefore = $this->rankOf($user, $before);
        $rankAfter = $this->rankOf($user, $after);

        if ($rankAfter !== null && ($rankBefore === null || $rankAfter < $rankBefore)) {
            LearnerAchieved::leaderboardRank($user, $rankAfter, $after[$rankAfter - 1]['points'])->announce();
        }
    }

    /**
     * Top SIZE learners by the total of their best scores over all the published lessons, best first (ties go to whoever
     * has the lowest user id). A learner without any point is left out.
     *
     * @return list<array{userId: int, name: string, classroom: string|null, avatarUrl: string|null, points: int}>
     */
    private function compute(): array
    {
        return LessonScore::query()
            ->onPublishedLessons()
            ->whereHas('user')
            ->groupBy('user_id')
            ->selectRaw('user_id, sum(score) as points')
            ->havingRaw('sum(score) > 0')
            ->orderByDesc('points')
            ->orderBy('user_id')
            ->limit(self::SIZE)
            ->with('user.classroom')
            ->get()
            ->map(fn (LessonScore $row): array => [
                'userId' => (int) $row->user_id,
                'name' => $row->user->name,
                'classroom' => $row->user->classroom?->name,
                'classroomStyle' => $row->user->classroom?->badgeStyle(),
                'avatarUrl' => $row->user->avatar_url,
                'points' => (int) $row->points,
            ])
            ->all();
    }

    /**
     * The 1-based rank of the user in the BXH, or null when they are not in it.
     *
     * @param  list<array{userId: int, name: string, classroom: string|null, avatarUrl: string|null, points: int}>  $top
     */
    private function rankOf(User $user, array $top): ?int
    {
        $index = array_search($user->id, array_column($top, 'userId'), true);

        return $index === false ? null : $index + 1;
    }
}
