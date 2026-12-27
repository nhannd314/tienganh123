<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use App\Enums\HomeworkSubmissionType;
use App\Filament\Resources\Homework\HomeworkActions;
use App\Models\HomeworkSubmission;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The recordings and photos learners handed in as the homework of the lesson, newest first. Approving one approves the
 * whole homework of its learner.
 */
class HomeworkSubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'homeworkSubmissions';

    protected static ?string $title = 'Bài nộp';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->select('homework_submissions.*')->withApproval()->with('user.classroom'))
            ->columns([
                TextColumn::make('user.name')
                    ->label('Học sinh')
                    ->searchable(),
                TextColumn::make('user.classroom.name')
                    ->label('Lớp')
                    ->placeholder('—'),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->formatStateUsing(fn (HomeworkSubmissionType $state): string => $state->label()),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->state(fn (HomeworkSubmission $record): string => $record->is_approved ? 'Đã duyệt' : 'Chờ duyệt')
                    ->color(fn (string $state): string => $state === 'Đã duyệt' ? 'success' : 'warning'),
                TextColumn::make('created_at')
                    ->label('Nộp lúc')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Loại')
                    ->options(collect(HomeworkSubmissionType::cases())->mapWithKeys(fn (HomeworkSubmissionType $type): array => [$type->value => $type->label()])),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Mở')
                    ->visible(fn (HomeworkSubmission $record): bool => $record->path !== null)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (HomeworkSubmission $record): string => route('homework-submissions.show', $record), shouldOpenInNewTab: true),
                HomeworkActions::approve(),
                HomeworkActions::unapprove(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public function isReadOnly(): bool
    {
        return false;
    }
}
