<?php

namespace App\Http\Controllers;

use App\Enums\AffiliateCommissionStatus;
use App\Enums\AffiliatePayoutStatus;
use App\Http\Requests\UpdateAffiliateBankRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Mail\AffiliatePayoutRequested;
use App\Models\AffiliatePayout;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonReview;
use App\Models\LessonScore;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AvatarImage;
use App\Services\Leaderboard;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    private const TABS = ['achievements', 'info', 'courses', 'affiliate'];

    private const PROFILE_FIELDS = ['name', 'phone', 'avatar', 'birthday', 'grade', 'school', 'parent_email', 'parent_phone'];

    private const RECENT_REVIEWS = 6;

    /** A lesson counts as completed from this review percent on. */
    private const COMPLETED_PERCENT = 80;

    /** A lesson the class was given stops being a task once reviewed beyond this percent. */
    private const TASK_DONE_ABOVE_PERCENT = 80;

    /**
     * Show the profile of the signed-in learner on the tab asked for (by default the study tasks, with the achievements
     * under them).
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'achievements';

        $data = match ($tab) {
            'achievements' => $this->achievements($user),
            'courses' => ['subscriptions' => $this->courseSubscriptions($user)],
            'affiliate' => $this->affiliate($user),
            default => ['isEditing' => $request->boolean('edit') || ($request->session()->get('errors')?->hasAny(self::PROFILE_FIELDS) ?? false)],
        };

        return view('profile.show', ['user' => $user, 'tab' => $tab, ...$data]);
    }

    /**
     * Save the personal information of the learner.
     */
    public function update(UpdateProfileRequest $request, AvatarImage $avatars): RedirectResponse
    {
        $user = $request->user();
        $data = $request->profileData();
        unset($data['avatar']);

        if ($request->hasFile('avatar')) {
            $previousAvatar = $user->avatar;
            $data['avatar'] = $avatars->store($request->file('avatar'));

            if ($previousAvatar) {
                Storage::disk('public')->delete($previousAvatar);
            }
        }

        $user->update($data);

        return redirect()
            ->route('profile.show', ['tab' => 'info'])
            ->with('status', 'Thông tin của bạn đã được cập nhật.');
    }

    /**
     * Change the password of the learner.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return redirect()
            ->route('profile.show', ['tab' => 'info'])
            ->with('status', 'Mật khẩu của bạn đã được đổi.');
    }

    /**
     * Save the bank account the affiliate payouts of the learner are sent to.
     */
    public function updateAffiliateBank(UpdateAffiliateBankRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return redirect()
            ->route('profile.show', ['tab' => 'affiliate'])
            ->with('status', 'Tài khoản nhận tiền của bạn đã được lưu.');
    }

    /**
     * Ask to withdraw the approved commissions: opens a payout and mails the owner. Needs a bank account and the
     * minimum payout in approved commissions.
     */
    public function requestAffiliatePayout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $back = redirect()->route('profile.show', ['tab' => 'affiliate']);

        if (blank($user->affiliate_bank_name) || blank($user->affiliate_bank_account_number) || blank($user->affiliate_bank_account_name)) {
            return $back->withErrors(['payout' => 'Bạn cần nhập tài khoản nhận tiền trước khi rút.']);
        }

        $payout = AffiliatePayout::openFor($user);

        if ($payout === null) {
            return $back->withErrors(['payout' => 'Bạn cần có tối thiểu '.number_format(config('affiliate.minimum_payout'), 0, ',', '.').'₫ hoa hồng đã duyệt để rút tiền.']);
        }

        if (filled($to = config('payment.notify_email'))) {
            rescue(fn () => Mail::to($to)->send(new AffiliatePayoutRequested($payout)));
        }

        return $back->with('status', 'Đã gửi yêu cầu rút tiền. Chúng tôi sẽ chuyển khoản cho bạn sớm.');
    }

    /**
     * The referral link, the people brought in and the commissions earned by the learner.
     *
     * @return array<string, mixed>
     */
    private function affiliate(User $user): array
    {
        $totals = $user->affiliateCommissions()
            ->selectRaw('status, SUM(amount) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'referralUrl' => $user->referralUrl(),
            'referralCount' => $user->referrals()->count(),
            'commissionRate' => $user->affiliateCommissionRate(),
            'payableBalance' => $user->affiliatePayableBalance(),
            'pendingPayout' => $user->affiliatePayouts()->where('status', AffiliatePayoutStatus::Pending)->exists(),
            'earnings' => collect(AffiliateCommissionStatus::cases())
                ->mapWithKeys(fn (AffiliateCommissionStatus $status): array => [$status->value => (int) ($totals[$status->value] ?? 0)]),
            'commissions' => $user->affiliateCommissions()->with('referredUser')->latest('id')->limit(20)->get(),
        ];
    }

    /**
     * Totals, progress per course and the latest review attempts of the learner.
     *
     * @return array<string, mixed>
     */
    private function achievements(User $user): array
    {
        $courses = $this->joinedCourses($user);
        $percents = Lesson::reviewPercentsFor($user, Lesson::query()->pluck('id'));
        $completedLessonIds = $percents->filter(fn (int $percent): bool => $percent >= self::COMPLETED_PERCENT)->keys();

        $courseProgress = $courses->map(function (Course $course) use ($completedLessonIds): array {
            $lessonIds = $course->lessons()->pluck('lessons.id');
            $done = $lessonIds->intersect($completedLessonIds)->count();

            return [
                'course' => $course,
                'done' => $done,
                'total' => $lessonIds->count(),
                'percent' => $lessonIds->isEmpty() ? 0 : (int) round($done / $lessonIds->count() * 100),
            ];
        });

        $recentReviews = LessonReview::query()
            ->with('lesson')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(self::RECENT_REVIEWS)
            ->get();

        return [
            'tasks' => $this->studyTasks($user),
            'stats' => [
                'lessons' => $completedLessonIds->count(),
                'words' => Lesson::query()->whereIn('id', $completedLessonIds)->get()
                    ->sum(fn (Lesson $lesson): int => $lesson->reviewWords()->count()),
                'score' => app(Leaderboard::class)->pointsOf($user),
                'rank' => app(Leaderboard::class)->standingOf($user),
                'ranked' => app(Leaderboard::class)->rankedCount(),
            ],
            'courseProgress' => $courseProgress,
            'recentReviews' => $recentReviews,
            'lessonPercents' => $percents,
        ];
    }

    /**
     * The published lessons the timetable gave the class of the learner up to today, newest first, that they have not
     * reviewed beyond TASK_DONE_ABOVE_PERCENT. The homework is part of the lesson, so it is left out for who may not
     * learn the lesson, and once they ticked it as done.
     *
     * @return Collection<int, array{lesson: Lesson, assignedOn: CarbonInterface, percent: int, homeworkHtml: string, isPendingReview: bool, url: string, reviewUrl: string}>
     */
    private function studyTasks(User $user): Collection
    {
        if ($user->classroom_id === null) {
            return collect();
        }

        // The sessions come newest first, so unique() keeps the latest day each lesson was given.
        $assigned = ClassSession::query()
            ->with('lessons.unit.course')
            ->where('classroom_id', $user->classroom_id)
            ->whereDate('date', '<=', now()->toDateString())
            ->orderByDesc('date')
            ->orderByDesc('shift')
            ->get()
            ->flatMap(fn (ClassSession $session) => $session->lessons->map(fn (Lesson $lesson): array => ['lesson' => $lesson, 'assignedOn' => $session->date]))
            ->unique(fn (array $task): int => $task['lesson']->id)
            ->filter(fn (array $task): bool => $task['lesson']->is_published && $task['lesson']->unit?->course?->is_published);

        $percents = Lesson::reviewPercentsFor($user, $assigned->map(fn (array $task): int => $task['lesson']->id));

        $doneHomeworkIds = $user->doneHomeworkLessons()->pluck('lessons.id');
        $submittedLessonIds = $user->homeworkSubmissions()->pluck('lesson_id');

        return $assigned
            ->map(function (array $task) use ($user, $percents, $doneHomeworkIds, $submittedLessonIds): array {
                $lesson = $task['lesson'];
                $route = [$lesson->unit->course, $lesson->unit, $lesson];

                return [
                    ...$task,
                    'percent' => $percents->get($lesson->id, 0),
                    'homeworkHtml' => ! $doneHomeworkIds->contains($lesson->id) && Gate::forUser($user)->allows('learn', $lesson) ? $lesson->homework_html : '',
                    'isPendingReview' => $submittedLessonIds->contains($lesson->id),
                    'url' => route('lessons.show', $route),
                    'reviewUrl' => route('lessons.review.show', [...$route, 1]),
                ];
            })
            ->reject(fn (array $task): bool => $task['percent'] > self::TASK_DONE_ABOVE_PERCENT)
            ->values();
    }

    /**
     * The courses the learner subscribed to, followed by the other published courses they studied a lesson of.
     *
     * @return Collection<int, Course>
     */
    private function joinedCourses(User $user): Collection
    {
        $studied = Course::query()
            ->published()
            ->whereHas('lessons', fn (Builder $lessons) => $lessons
                ->whereIn('lessons.id', LessonReview::query()->where('user_id', $user->id)->select('lesson_id'))
                ->orWhereIn('lessons.id', LessonScore::query()->where('user_id', $user->id)->select('lesson_id')))
            ->get();

        return $this->courseSubscriptions($user)->pluck('subscribable')->filter()->toBase()
            ->merge($studied)
            ->unique('id')
            ->values();
    }

    /**
     * The course subscriptions of the learner, newest first.
     *
     * @return Collection<int, Subscription>
     */
    private function courseSubscriptions(User $user): Collection
    {
        return $user->subscriptions()
            ->where('subscribable_type', (new Course)->getMorphClass())
            ->with('subscribable')
            ->latest('starts_at')
            ->get();
    }
}
