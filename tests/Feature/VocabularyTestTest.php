<?php

use App\Services\VocabularyTestPaper;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const VOCABULARY_TEST_WORDS = "apple [n] quả táo\nrun [v] chạy [n] sự chạy\n\nbeautiful [adj] đẹp\ncat [n] con mèo\ndog [n] con chó";

it('links the vocabulary test page in the footer and shows its form', function () {
    $this->get(route('home'))->assertOk()->assertSee('Kiểm tra từ vựng')->assertSee(route('vocabulary-tests.create'));

    $this->get(route('vocabulary-tests.create'))
        ->assertOk()
        ->assertSee('name="words"', false)
        ->assertSee('Số lượng mã đề')
        ->assertSee('Tạo thêm file đáp án');
});

it('reads each word with all its meanings and skips blank lines', function () {
    expect(app(VocabularyTestPaper::class)->parse(VOCABULARY_TEST_WORDS)['words'])->toBe([
        ['word' => 'apple', 'meaning' => '(n) quả táo'],
        ['word' => 'run', 'meaning' => "(v) chạy\n(n) sự chạy"],
        ['word' => 'beautiful', 'meaning' => '(adj) đẹp'],
        ['word' => 'cat', 'meaning' => '(n) con mèo'],
        ['word' => 'dog', 'meaning' => '(n) con chó'],
    ]);
});

it('gives each paper code all the words', function () {
    $paper = app(VocabularyTestPaper::class);
    $words = $paper->parse(VOCABULARY_TEST_WORDS)['words'];

    $papers = $paper->papers($words, 3);

    expect(array_column($papers, 'code'))->toBe([101, 102, 103]);

    foreach ($papers as $codePaper) {
        expect($codePaper['words'])->toEqualCanonicalizing($words);
    }
});

it('downloads a single paper as a PDF', function () {
    $this->post(route('vocabulary-tests.store'), ['title' => 'Unit 1', 'words' => VOCABULARY_TEST_WORDS, 'paper_count' => 1, 'with_answers' => '0'])
        ->assertOk()
        ->assertDownload('unit-1.pdf')
        ->assertHeader('Content-Type', 'application/pdf');
});

it('downloads every paper code and the answers in a ZIP', function () {
    $response = $this->post(route('vocabulary-tests.store'), ['words' => VOCABULARY_TEST_WORDS, 'paper_count' => 2, 'with_answers' => '1'])
        ->assertOk()
        ->assertDownload('kiem-tra-tu-vung.zip');

    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    $names = collect(range(0, $zip->numFiles - 1))->map(fn (int $index): string => $zip->getNameIndex($index))->all();
    $zip->close();

    expect($names)->toBe(['kiem-tra-tu-vung-ma-de-101.pdf', 'kiem-tra-tu-vung-ma-de-102.pdf', 'kiem-tra-tu-vung-dap-an.pdf']);
});

it('lays out the meanings 4 per row, each followed by a row to write the words, filled only in the answers', function () {
    $papers = app(VocabularyTestPaper::class)->papers(app(VocabularyTestPaper::class)->parse(VOCABULARY_TEST_WORDS)['words'], 1);
    $render = fn (bool $withAnswers): string => view('vocabulary-tests.pdf', ['title' => 'Unit 1', 'papers' => $papers, 'withAnswers' => $withAnswers, 'showCode' => false])->render();

    $test = $render(false);

    expect(substr_count($test, '<tr class="meaning">'))->toBe(2)
        ->and(substr_count($test, '<tr class="answer">'))->toBe(2)
        ->and(substr_count($test, 'class="empty"'))->toBe(6)
        ->and($test)->toContain('(n) quả táo')->toContain('Họ và tên')->not->toContain('apple')->not->toContain('beautiful');

    expect($render(true))->toContain('apple')->toContain('beautiful')->not->toContain('Họ và tên');
});

it('refuses the lines that do not follow the format', function (string $words, string $message) {
    $this->from(route('vocabulary-tests.create'))
        ->post(route('vocabulary-tests.store'), ['words' => $words, 'paper_count' => 1])
        ->assertRedirect(route('vocabulary-tests.create'))
        ->assertSessionHasErrors(['words' => $message]);
})->with([
    'no part of speech' => ["apple [n] quả táo\nbanana quả chuối", 'Sai định dạng (cần dạng "apple [n] quả táo"): banana quả chuối'],
    'no word' => ['[n] quả táo', 'Sai định dạng (cần dạng "apple [n] quả táo"): [n] quả táo'],
    'no meaning' => ['apple [n]', 'Sai định dạng (cần dạng "apple [n] quả táo"): apple [n]'],
    'only blank lines' => ["\n \n", 'Bạn chưa nhập từ nào.'],
]);

it('limits the number of paper codes', function () {
    $this->post(route('vocabulary-tests.store'), ['words' => VOCABULARY_TEST_WORDS, 'paper_count' => VocabularyTestPaper::MAX_PAPERS + 1])
        ->assertSessionHasErrors(['paper_count' => 'Tối đa '.VocabularyTestPaper::MAX_PAPERS.' mã đề.']);
});
