<?php

namespace App\Filament\Resources\Homework;

use App\Models\HomeworkSubmission;
use Filament\Actions\Action;

/**
 * Approving the homework a learner handed in, shared by the "Bài tập" resource and the "Bài nộp" tab of a lesson. The
 * table has to select `is_approved` (see HomeworkSubmission::withApproval).
 */
class HomeworkActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Duyệt')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (HomeworkSubmission $record): bool => ! $record->is_approved)
            ->action(fn (HomeworkSubmission $record) => $record->approve());
    }

    public static function unapprove(): Action
    {
        return Action::make('unapprove')
            ->label('Bỏ duyệt')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->visible(fn (HomeworkSubmission $record): bool => $record->is_approved)
            ->action(fn (HomeworkSubmission $record) => $record->unapprove());
    }
}
