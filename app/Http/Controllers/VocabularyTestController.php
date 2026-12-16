<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVocabularyTestRequest;
use App\Services\VocabularyTestPaper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

/**
 * The page to make printable vocabulary tests (/kiem-tra-tu-vung) from a typed word list: one PDF per paper code, the
 * words shuffled in each, and optionally one PDF with the answers of every code. A single paper without answers is
 * downloaded as is, more files come in a ZIP.
 */
class VocabularyTestController extends Controller
{
    public function create(): View
    {
        return view('vocabulary-tests.create', [
            'maxPapers' => VocabularyTestPaper::MAX_PAPERS,
            'maxWords' => VocabularyTestPaper::MAX_WORDS,
        ]);
    }

    public function store(StoreVocabularyTestRequest $request, VocabularyTestPaper $paper): Response
    {
        $title = filled($request->validated('title')) ? Str::squish($request->validated('title')) : 'Kiểm tra từ vựng';
        $papers = $paper->papers($paper->parse($request->validated('words'))['words'], (int) $request->validated('paper_count'));
        $filename = Str::slug($title) ?: 'kiem-tra-tu-vung';
        $showCode = count($papers) > 1;

        $files = collect($papers)->mapWithKeys(fn (array $codePaper): array => [
            "{$filename}-ma-de-{$codePaper['code']}.pdf" => $this->pdf($title, [$codePaper], withAnswers: false, showCode: $showCode),
        ]);

        if ($request->boolean('with_answers')) {
            $files->put("{$filename}-dap-an.pdf", $this->pdf($title, $papers, withAnswers: true, showCode: $showCode));
        }

        if ($files->count() === 1) {
            return response()->streamDownload(fn () => print ($files->first()), "{$filename}.pdf", ['Content-Type' => 'application/pdf']);
        }

        return $this->zip($files->all(), "{$filename}.zip");
    }

    /**
     * @param  list<array{code: int, words: list<array{word: string, meaning: string}>}>  $papers
     */
    private function pdf(string $title, array $papers, bool $withAnswers, bool $showCode): string
    {
        return Pdf::loadView('vocabulary-tests.pdf', compact('title', 'papers', 'withAnswers', 'showCode'))->output();
    }

    /**
     * @param  array<string, string>  $files  file name => contents
     */
    private function zip(array $files, string $name): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'vocab-test');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the ZIP of the vocabulary tests.');
        }

        foreach ($files as $fileName => $contents) {
            $zip->addFromString($fileName, $contents);
        }

        $zip->close();

        return response()->download($path, $name, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
