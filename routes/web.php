<?php

use App\Http\Controllers\Admin\ClassScheduleController;
use App\Http\Controllers\Admin\LessonImagesController;
use App\Http\Controllers\Admin\TuitionController;
use App\Http\Controllers\Admin\WordScenesController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseEnrollmentController;
use App\Http\Controllers\CourseIndexController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\FlashcardSetController;
use App\Http\Controllers\FlashcardSetIndexController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HomeworkCompletionController;
use App\Http\Controllers\HomeworkSubmissionController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonGameController;
use App\Http\Controllers\LessonLearnersController;
use App\Http\Controllers\LessonReviewController;
use App\Http\Controllers\MembershipEnrollmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentStatusController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostIndexController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SentenceSetController;
use App\Http\Controllers\SentenceSetIndexController;
use App\Http\Controllers\SentenceSetReviewController;
use App\Http\Controllers\SepayWebhookController;
use App\Http\Controllers\SlideDeckController;
use App\Http\Controllers\VocabularyController;
use App\Http\Controllers\VocabularyIndexController;
use App\Http\Controllers\VocabularyReviewController;
use App\Http\Controllers\VocabularyTestController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureLessonAccess;
use App\Http\Middleware\EnsureLessonGamesUnlocked;
use App\Http\Middleware\EnsureMember;
use App\Http\Middleware\VerifySepayWebhook;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/khoa-hoc', CourseIndexController::class)->name('courses.index');
Route::get('/khoa-hoc/{course:slug}', CourseController::class)->name('courses.show');
Route::get('/khoa-hoc/{course:slug}/dang-ky', CourseEnrollmentController::class)->middleware('auth')->name('courses.enroll');
Route::get('/thanh-vien/dang-ky', MembershipEnrollmentController::class)->middleware('auth')->name('membership.enroll');
Route::middleware(EnsureMember::class)->group(function () {
    Route::get('/slide', [SlideDeckController::class, 'index'])->name('slides.index');
    Route::post('/slide', [SlideDeckController::class, 'store'])->middleware('throttle:10,1')->name('slides.store');
    Route::get('/slide/{slideDeck}/sua', [SlideDeckController::class, 'edit'])->name('slides.edit');
    Route::put('/slide/{slideDeck}', [SlideDeckController::class, 'update'])->middleware('throttle:10,1')->name('slides.update');
});
Route::delete('/slide/{slideDeck}', [SlideDeckController::class, 'destroy'])->middleware('auth')->name('slides.destroy');
Route::get('/s/{slideDeck}', [SlideDeckController::class, 'show'])->name('slides.show');
Route::get('/tim-kiem', SearchController::class)->name('search');
Route::get('/tu-vung', VocabularyIndexController::class)->name('vocabularies.index');
Route::get('/tu-vung/{vocabulary:slug}', VocabularyController::class)->name('vocabularies.show');
Route::get('/tu-vung/{vocabulary:slug}/on-tap/{step}', VocabularyReviewController::class)
    ->whereIn('step', ['1', '2', '3'])
    ->middleware('auth')
    ->name('vocabularies.review');
Route::get('/flashcard', FlashcardSetIndexController::class)->name('flashcards.index');
Route::get('/flashcard/{flashcardSet:slug}', FlashcardSetController::class)->name('flashcards.show');
Route::get('/cau-mau', SentenceSetIndexController::class)->name('sentences.index');
Route::get('/cau-mau/{sentenceSet:slug}', SentenceSetController::class)->name('sentences.show');
Route::get('/cau-mau/{sentenceSet:slug}/on-tap/{step}', SentenceSetReviewController::class)
    ->whereIn('step', ['7', '8', '9'])
    ->middleware('auth')
    ->name('sentences.review');
Route::get('/kiem-tra-tu-vung', [VocabularyTestController::class, 'create'])->name('vocabulary-tests.create');
// Each call renders PDFs, hence the rate limit.
Route::post('/kiem-tra-tu-vung', [VocabularyTestController::class, 'store'])->middleware('throttle:20,1')->name('vocabulary-tests.store');
Route::get('/de-thi/{exam:slug}', [ExamController::class, 'show'])->name('exams.show');
Route::post('/de-thi/{exam:slug}/bat-dau', [ExamController::class, 'start'])->middleware('throttle:10,1')->name('exams.start');
Route::get('/de-thi/{exam:slug}/lam-bai', [ExamController::class, 'take'])->name('exams.take');
Route::post('/de-thi/{exam:slug}/nop-bai', [ExamController::class, 'submit'])->name('exams.submit');
Route::get('/de-thi/{exam:slug}/ket-qua', [ExamController::class, 'result'])->name('exams.result');
// Each call is a paid Azure request, hence the rate limit.
Route::post('/de-thi/{exam:slug}/phat-am', [ExamController::class, 'pronounce'])->middleware('throttle:20,1')->name('exams.pronounce');
Route::get('/blog-tieng-anh', PostIndexController::class)->name('posts.index');
Route::get('/blog-tieng-anh/{post:slug}', PostController::class)->name('posts.show');
Route::view('/tools/crossword', 'tools.crossword')->name('tools.crossword');
Route::view('/tools/wordsearch', 'tools.wordsearch')->name('tools.wordsearch');
Route::get('/trang/{page:slug}', PageController::class)->name('pages.show');
Route::get('/ho-so', [ProfileController::class, 'show'])->middleware('auth')->name('profile.show');
Route::put('/ho-so', [ProfileController::class, 'update'])->middleware('auth')->name('profile.update');
Route::put('/ho-so/gioi-thieu', [ProfileController::class, 'updateAffiliateBank'])->middleware('auth')->name('profile.affiliate.update');
Route::post('/ho-so/gioi-thieu/rut-tien', [ProfileController::class, 'requestAffiliatePayout'])->middleware('auth')->name('profile.affiliate.payout');
Route::put('/ho-so/mat-khau', [ProfileController::class, 'updatePassword'])->middleware('auth')->name('profile.password.update');
Route::middleware('auth')->prefix('thach-dau')->name('challenges.')->group(function () {
    Route::get('/bai-hoc', [ChallengeController::class, 'lessons'])->name('lessons');
    Route::post('/', [ChallengeController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::post('/{challenge}/chap-nhan', [ChallengeController::class, 'accept'])->can('respond', 'challenge')->name('accept');
    Route::post('/{challenge}/tu-choi', [ChallengeController::class, 'decline'])->can('respond', 'challenge')->name('decline');
    Route::post('/{challenge}/huy', [ChallengeController::class, 'cancel'])->can('cancel', 'challenge')->name('cancel');
    Route::get('/{challenge}', [ChallengeController::class, 'show'])->can('view', 'challenge')->name('show');
    Route::get('/{challenge}/trang-thai', [ChallengeController::class, 'state'])->can('view', 'challenge')->name('state');
    Route::post('/{challenge}/san-sang', [ChallengeController::class, 'ready'])->can('view', 'challenge')->name('ready');
    Route::post('/{challenge}/go-chu', [ChallengeController::class, 'type'])->can('view', 'challenge')->middleware('throttle:600,1')->name('type');
});
Route::get('/thanh-toan/{payment}/trang-thai', PaymentStatusController::class)->middleware('auth')->name('payments.status');
Route::get('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}', LessonController::class)
    ->scopeBindings()
    ->middleware(EnsureLessonAccess::class)
    ->name('lessons.show');
Route::post('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/bai-tap', HomeworkCompletionController::class)
    ->scopeBindings()
    ->middleware(['auth', EnsureLessonAccess::class])
    ->name('lessons.homework.update');
Route::post('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/bai-tap/nop', [HomeworkSubmissionController::class, 'store'])
    ->scopeBindings()
    ->middleware(['auth', EnsureLessonAccess::class, 'throttle:30,1'])
    ->name('lessons.homework.submissions.store');
Route::get('/bai-nop/{submission}', [HomeworkSubmissionController::class, 'show'])->middleware('auth')->can('view', 'submission')->name('homework-submissions.show');
Route::delete('/bai-nop/{submission}', [HomeworkSubmissionController::class, 'destroy'])->middleware('auth')->can('delete', 'submission')->name('homework-submissions.destroy');
Route::get('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/passage/{format}', [LessonController::class, 'exportPassage'])
    ->whereIn('format', ['pdf', 'word'])
    ->scopeBindings()
    ->middleware(EnsureLessonAccess::class)
    ->name('lessons.passage.export');
Route::get('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/thanh-tich', LessonLearnersController::class)
    ->scopeBindings()
    ->middleware(EnsureLessonAccess::class)
    ->name('lessons.learners');
Route::get('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/tro-choi', [LessonGameController::class, 'index'])
    ->scopeBindings()
    ->middleware([EnsureLessonAccess::class, EnsureLessonGamesUnlocked::class])
    ->name('lessons.games');
Route::get('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/tro-choi/{game}', [LessonGameController::class, 'show'])
    ->scopeBindings()
    ->middleware([EnsureLessonAccess::class, EnsureLessonGamesUnlocked::class])
    ->name('lessons.games.show');
Route::post('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/tro-choi/{game}/thanh-tich', [LessonGameController::class, 'storeScore'])
    ->scopeBindings()
    ->middleware(['auth', EnsureLessonAccess::class, EnsureLessonGamesUnlocked::class, 'throttle:30,1'])
    ->name('lessons.games.score');
Route::get('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/review/{step}', [LessonReviewController::class, 'show'])
    ->whereIn('step', ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'])
    ->scopeBindings()
    ->middleware(EnsureLessonAccess::class)
    ->name('lessons.review.show');
Route::post('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/review/{step}', [LessonReviewController::class, 'store'])
    ->whereIn('step', ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'])
    ->scopeBindings()
    ->middleware(['auth', EnsureLessonAccess::class])
    ->name('lessons.review.store');
// Each call is a paid Azure request, hence the rate limit.
Route::post('/khoa-hoc/{course:slug}/{unit:slug}/{lesson:slug}/review/phat-am', [LessonReviewController::class, 'pronounce'])
    ->scopeBindings()
    ->middleware([EnsureLessonAccess::class, 'throttle:20,1'])
    ->name('lessons.review.pronounce');
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/dang-nhap/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/dang-nhap/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/dang-ky', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/dang-ky', [RegisteredUserController::class, 'store'])->name('register.store');
    Route::get('/quen-mat-khau', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/quen-mat-khau', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.store');
});
Route::post('/dang-xuat', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::post('/webhooks/sepay', SepayWebhookController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware(VerifySepayWebhook::class)
    ->name('webhooks.sepay');
Route::view('/demo', 'demo')->name('demo');

// Word scenes (a picture whose objects are tied to words): the list is in the Filament panel, the pages to make one are here.
Route::middleware(['auth', EnsureAdmin::class])->prefix('quan-tri/word-scenes')->name('admin.word-scenes.')->group(function () {
    Route::get('/create', [WordScenesController::class, 'create'])->name('create');
    Route::post('/', [WordScenesController::class, 'store'])->name('store');
    Route::get('/{wordScene}/edit', [WordScenesController::class, 'edit'])->name('edit');
    Route::put('/{wordScene}', [WordScenesController::class, 'update'])->name('update');
    Route::post('/{wordScene}/items', [WordScenesController::class, 'storeItem'])->name('items.store');
    Route::delete('/{wordScene}/items/{item}', [WordScenesController::class, 'destroyItem'])->scopeBindings()->name('items.destroy');
});

// The pictures of a lesson with audio files pinned on them: edited here, opened from the lesson in the Filament panel.
Route::middleware(['auth', EnsureAdmin::class])->prefix('quan-tri/lessons/{lesson}/anh')->name('admin.lesson-images.')->group(function () {
    Route::get('/', [LessonImagesController::class, 'index'])->name('index');
    Route::post('/', [LessonImagesController::class, 'store'])->name('store');
    Route::delete('/{image}', [LessonImagesController::class, 'destroy'])->scopeBindings()->name('destroy');
    Route::post('/{image}/audio', [LessonImagesController::class, 'storeAudio'])->name('audios.store');
    Route::put('/{image}/audio/{audio}', [LessonImagesController::class, 'updateAudio'])->name('audios.update');
    Route::delete('/{image}/audio/{audio}', [LessonImagesController::class, 'destroyAudio'])->name('audios.destroy');
});

// The class timetable: the month to edit for admins, the week before the current one for everyone else.
Route::middleware(['auth', EnsureAdmin::class])->group(function () {
    Route::get('/hoc-phi', [TuitionController::class, 'index'])->name('admin.tuition.index');
    Route::put('/hoc-phi', [TuitionController::class, 'update'])->name('admin.tuition.update');
    Route::post('/hoc-phi/giao-dich/{bankTransaction}/duyet', [TuitionController::class, 'approve'])->name('admin.tuition.approve');
    Route::post('/hoc-phi/giao-dich/{bankTransaction}/bo-qua', [TuitionController::class, 'dismiss'])->name('admin.tuition.dismiss');
});
Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->middleware('auth')->name('notifications.show');
Route::get('/schedule', [ClassScheduleController::class, 'index'])->name('admin.schedule.index');
Route::put('/schedule', [ClassScheduleController::class, 'update'])->middleware(['auth', EnsureAdmin::class])->name('admin.schedule.update');
