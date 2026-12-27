<?php

namespace App\Filament\Resources\Homework;

use App\Enums\HomeworkSubmissionType;
use App\Filament\Resources\Homework\Pages\ManageHomework;
use App\Models\HomeworkSubmission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * The homework learners handed in, across every lesson: one row for each learner and lesson, to look at and approve.
 */
class HomeworkResource extends Resource
{
    protected static ?string $model = HomeworkSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Learning content';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'homework';

    protected static ?string $modelLabel = 'bài tập';

    protected static ?string $pluralModelLabel = 'Bài tập';

    /**
     * How many wait to be approved.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = HomeworkSubmission::query()->latestOfEachHomework()->approved(false)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->select('homework_submissions.*')
                ->latestOfEachHomework()
                ->withApproval()
                ->with(['user.classroom', 'lesson.unit.course']))
            ->columns([
                TextColumn::make('user.name')
                    ->label('Học sinh')
                    ->searchable(),
                TextColumn::make('user.classroom.name')
                    ->label('Lớp')
                    ->placeholder('—'),
                TextColumn::make('lesson.title')
                    ->label('Bài học')
                    ->description(fn (HomeworkSubmission $record): string => collect([$record->lesson->unit?->course?->title, $record->lesson->unit?->title])->filter()->implode(' · '))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('files')
                    ->label('Số file')
                    ->state(fn (HomeworkSubmission $record): string => $record->homeworkFiles()->whereNotNull('path')->count() ?: HomeworkSubmissionType::Manual->label()),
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
                TernaryFilter::make('approval')
                    ->label('Trạng thái')
                    ->placeholder('Tất cả')
                    ->trueLabel('Đã duyệt')
                    ->falseLabel('Chờ duyệt')
                    ->queries(
                        true: fn (Builder $query) => $query->approved(),
                        false: fn (Builder $query) => $query->approved(false),
                    ),
                SelectFilter::make('classroom')
                    ->label('Lớp')
                    ->relationship('user.classroom', 'name')
                    ->preload(),
                SelectFilter::make('lesson')
                    ->label('Bài học')
                    ->relationship('lesson', 'title')
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('files')
                    ->label('Xem bài')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (HomeworkSubmission $record): string => $record->user->name.' · '.$record->lesson->title)
                    ->modalContent(fn (HomeworkSubmission $record) => view('filament.homework.files', ['files' => $record->homeworkFiles()]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Đóng'),
                HomeworkActions::approve(),
                HomeworkActions::unapprove(),
                Action::make('remove')
                    ->label('Xóa')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Xóa mọi file học sinh đã nộp cho bài này.')
                    ->action(function (HomeworkSubmission $record): void {
                        $record->unapprove();
                        $record->homeworkFiles()->each->delete();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageHomework::route('/'),
        ];
    }
}
