<?php

use App\Enums\ExamGroupType;
use App\Enums\ExamQuestionType;
use App\Filament\Resources\Exams\Pages\CreateExam;
use App\Filament\Resources\Exams\Pages\EditExam;
use App\Filament\Resources\Exams\Pages\ListExams;
use App\Filament\Resources\Exams\RelationManagers\AttemptsRelationManager;
use App\Jobs\FetchWordIpa;
use App\Jobs\GenerateSentenceAudio;
use App\Jobs\GenerateWordAudio;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamGroup;
use App\Models\ExamQuestion;
use App\Models\Sentence;
use App\Models\User;
use App\Models\Word;
use App\Services\ExamPaper;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Queue::fake([FetchWordIpa::class, GenerateWordAudio::class]);
    $this->actingAs(User::factory()->create());
});

it('saves an exam with its groups, questions and words in order', function () {
    $undoRepeaterFake = Repeater::fake();
    $course = Course::factory()->create();
    $apple = Word::factory()->create(['word' => 'apple']);
    $cat = Word::factory()->create(['word' => 'cat']);

    Livewire::test(CreateExam::class)
        ->fillForm([
            'course_id' => $course->id,
            'title' => 'Kiểm tra cuối kỳ',
            'password' => 'abc123',
            'duration_minutes' => 45,
            'groups' => [
                [
                    'type' => ExamGroupType::Questions->value,
                    'title' => 'Ngữ pháp',
                    'instructions' => 'Chọn đáp án đúng.',
                    'weight' => 2,
                    'questions' => [
                        ['type' => ExamQuestionType::Choice->value, 'prompt' => 'She ___ a cat.', 'options' => ['have', 'has'], 'answer' => 'b'],
                        ['type' => ExamQuestionType::Fill->value, 'prompt' => 'I ___ (go) home yesterday.', 'answer' => 'went'],
                    ],
                ],
                [
                    'type' => ExamGroupType::MeaningToWord->value,
                    'title' => 'Từ vựng',
                    'weight' => 1,
                    'word_ids' => "Cat\napple, cat",
                ],
                [
                    'type' => ExamGroupType::SentencePronunciation->value,
                    'title' => 'Đọc câu',
                    'weight' => 1,
                    'sentences' => "I like  football.\n\nMy mother is a teacher.\n",
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $exam = Exam::sole();
    [$grammar, $vocabulary, $reading] = $exam->groups;

    expect($exam)
        ->slug->toBe('kiem-tra-cuoi-ky')
        ->password->toBe('abc123')
        ->duration_minutes->toBe(45)
        ->and($grammar)
        ->type->toBe(ExamGroupType::Questions)
        ->weight->toBe(2.0)
        ->and($grammar->questions->pluck('answer')->all())->toBe(['b', 'went'])
        ->and($grammar->questions[0]->options)->toBe(['have', 'has'])
        ->and($vocabulary->word_ids)->toBe([$cat->id, $apple->id])
        ->and($reading->sentences)->toBe(['I like football.', 'My mother is a teacher.']);
});

it('requires the answer of a choice question to be the letter of one of its options', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateExam::class)
        ->fillForm([
            'course_id' => Course::factory()->create()->id,
            'title' => 'Kiểm tra',
            'groups' => [
                [
                    'type' => ExamGroupType::Questions->value,
                    'title' => 'Ngữ pháp',
                    'weight' => 1,
                    'questions' => [
                        ['type' => ExamQuestionType::Choice->value, 'prompt' => 'She ___ a cat.', 'options' => ['have', 'has'], 'answer' => 'c'],
                    ],
                ],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['groups.0.questions.0.answer' => 'Đáp án đúng phải là chữ cái của một lựa chọn, từ a đến b.']);

    $undoRepeaterFake();
});

it('refuses words that are not in the words table', function () {
    $undoRepeaterFake = Repeater::fake();
    Word::factory()->create(['word' => 'apple']);

    Livewire::test(CreateExam::class)
        ->fillForm([
            'course_id' => Course::factory()->create()->id,
            'title' => 'Kiểm tra',
            'groups' => [
                ['type' => ExamGroupType::Pronunciation->value, 'title' => 'Phát âm', 'weight' => 1, 'word_ids' => "apple\nunicorn"],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['groups.0.word_ids']);

    $undoRepeaterFake();

    expect(Exam::count())->toBe(0);
});

it('requires a passage with words in backticks for a listen and fill group', function () {
    $undoRepeaterFake = Repeater::fake();

    Livewire::test(CreateExam::class)
        ->fillForm([
            'course_id' => Course::factory()->create()->id,
            'title' => 'Kiểm tra',
            'groups' => [
                ['type' => ExamGroupType::ListenAndFill->value, 'title' => 'Nghe', 'weight' => 1, 'passage' => 'No word to fill in.'],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['groups.0.passage', 'groups.0.audio']);

    $undoRepeaterFake();
});

it('stores the sentences of a listen and fill sentences group, reusing the ones stored and voicing the new ones', function () {
    Queue::fake();
    $undoRepeaterFake = Repeater::fake();
    $stored = Sentence::factory()->create(['sentence' => 'I have an apple.', 'audio' => 'lessons/sentence-audio/apple.mp3']);

    Livewire::test(CreateExam::class)
        ->fillForm([
            'course_id' => Course::factory()->create()->id,
            'title' => 'Kiểm tra',
            'groups' => [
                ['type' => ExamGroupType::ListenSentenceAndFill->value, 'title' => 'Nghe câu', 'weight' => 1, 'sentences' => 'I have an `apple`.
My mother is a teacher.
'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect(ExamGroup::first()->sentences)->toBe(['I have an `apple`.', 'My mother is a teacher.'])
        ->and(Sentence::count())->toBe(2)
        ->and($stored->fresh()->audio)->toBe('lessons/sentence-audio/apple.mp3');

    $created = Sentence::firstWhere('sentence', 'My mother is a teacher.');
    Queue::assertPushed(GenerateSentenceAudio::class, 1);
    Queue::assertPushed(GenerateSentenceAudio::class, fn (GenerateSentenceAudio $job): bool => $job->sentence->is($created));
});

it('shows the words of a group one per line when editing', function () {
    $apple = Word::factory()->create(['word' => 'apple']);
    $cat = Word::factory()->create(['word' => 'cat']);
    $group = ExamGroup::factory()->forWords(ExamGroupType::WordToMeaning, [$cat, $apple])->create();

    $groups = Livewire::test(EditExam::class, ['record' => $group->exam->getRouteKey()])->get('data.groups');

    expect(collect($groups)->first()['word_ids'])->toBe("cat\napple");
});

it('downloads the blank paper of an exam as a PDF from the edit page', function () {
    $exam = Exam::factory()->withPassword()->create(['title' => 'Kiểm tra giữa kỳ']);
    ExamQuestion::factory()->for(ExamGroup::factory()->for($exam), 'group')->create();

    Livewire::test(EditExam::class, ['record' => $exam->getRouteKey()])
        ->callAction('pdf')
        ->assertFileDownloaded($exam->slug.'.pdf');

    Livewire::test(ListExams::class)
        ->callAction(TestAction::make('pdf')->table($exam))
        ->assertFileDownloaded($exam->slug.'.pdf');
});

it('lays out the meanings of a meaning to word group 4 per row with an empty space for the word, without the words', function () {
    $words = collect(['apple' => 'quả táo', 'cat' => 'con mèo', 'dog' => 'con chó', 'pen' => 'cái bút', 'book' => 'quyển sách'])
        ->map(fn (string $meaning, string $word): Word => Word::factory()->create(['word' => $word, 'meanings' => [['pos' => 'noun', 'meaning' => $meaning]]]));
    $group = ExamGroup::factory()->forWords(ExamGroupType::MeaningToWord, $words->values()->all())->create();

    $html = view('exams.pdf', ['exam' => $group->exam, 'sections' => app(ExamPaper::class)->sections($group->exam)])->render();

    expect(substr_count($html, '<tr>'))->toBe(2)
        ->and(substr_count($html, 'class="answer"'))->toBe(5)
        ->and(substr_count($html, 'class="empty"'))->toBe(3)
        ->and($html)->toContain('(n) quả táo')->toContain('5.</span> (n) quyển sách')
        ->not->toContain('apple')->not->toContain('book');
});

it('exports the selected results to Excel and shows the points of each group in a modal', function () {
    $exam = Exam::factory()->create();
    $group = ExamGroup::factory()->for($exam)->create(['title' => 'Phần nghe']);
    $attempt = ExamAttempt::factory()->for($exam)->create([
        'score' => 50,
        'submitted_at' => now(),
        'answers' => [['group_id' => $group->id, 'key' => '1', 'answer' => 'a', 'correct' => true, 'points' => 50]],
    ]);

    Livewire::test(AttemptsRelationManager::class, ['ownerRecord' => $exam, 'pageClass' => EditExam::class])
        ->callTableBulkAction('exportExcel', [$attempt])
        ->assertFileDownloaded();

    $html = view('filament.exams.attempt-details', [
        'attempt' => $attempt,
        'groups' => [['title' => 'Phần nghe', 'total' => 1, 'correct' => 1, 'points' => 50.0]],
    ])->render();

    expect($html)->toContain('Phần nghe')->toContain('border-collapse')->toContain('border border-gray-300');
});
