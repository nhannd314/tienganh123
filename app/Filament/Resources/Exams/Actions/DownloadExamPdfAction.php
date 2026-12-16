<?php

namespace App\Filament\Resources\Exams\Actions;

use App\Models\Exam;
use App\Services\ExamPaper;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadExamPdfAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'pdf';
    }

    /**
     * Download the blank paper of the exam for print (see resources/views/exams/pdf.blade.php), without the answers.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Tải đề thi (PDF)')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn (Exam $record): StreamedResponse => response()->streamDownload(
                fn () => print (Pdf::loadView('exams.pdf', [
                    'exam' => $record,
                    'sections' => app(ExamPaper::class)->sections($record),
                ])->output()),
                $record->slug.'.pdf',
                ['Content-Type' => 'application/pdf'],
            ));
    }
}
