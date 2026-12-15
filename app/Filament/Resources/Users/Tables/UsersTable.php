<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\Membership;
use App\Models\Classroom;
use App\Models\User;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('avatar')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                // The same total as the BXH (see App\Services\Leaderboard).
                TextColumn::make('lesson_scores_sum_score')
                    ->label('Điểm')
                    ->sum(['lessonScores' => fn (Builder $query) => $query->onPublishedLessons()], 'score')
                    ->default(0)
                    ->numeric(thousandsSeparator: '.')
                    ->sortable(),
                TextColumn::make('membership')
                    ->badge()
                    ->description(fn (User $record): ?string => $record->membership
                        ? ($record->membership_expires_on ? 'Đến '.$record->membership_expires_on->format('d/m/Y') : 'Vĩnh viễn')
                        : null)
                    ->color(fn (User $record): string => $record->isMember() ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('classroom.name')
                    ->label('Classroom')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('grade')
                    ->toggleable(),
                TextColumn::make('school')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('classroom')
                    ->relationship('classroom', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('grantMembership')
                        ->label('Thêm gói thành viên')
                        ->icon(Heroicon::OutlinedStar)
                        ->color('success')
                        ->schema([
                            Select::make('membership')
                                ->options(Membership::class)
                                ->default(Membership::Member)
                                ->required(),
                            DatePicker::make('membership_expires_on')
                                ->displayFormat('d/m/Y')
                                ->helperText('Last day of the membership. Leave empty for a membership that never expires.'),
                        ])
                        ->action(function (BulkAction $action, Collection $records, array $data): void {
                            $records->each(fn (User $user) => $user->update($data));
                            $action->success();
                        })
                        ->successNotificationTitle('Đã thêm gói thành viên')
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('assignClassroom')
                        ->label('Đổi lớp')
                        ->icon(Heroicon::OutlinedBuildingLibrary)
                        ->schema([
                            Select::make('classroom_id')
                                ->label('Lớp')
                                ->options(fn (): array => Classroom::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->placeholder('Không')
                                ->helperText('Để trống để bỏ học sinh khỏi lớp.'),
                        ])
                        ->action(function (BulkAction $action, Collection $records, array $data): void {
                            $records->each(fn (User $user) => $user->update(['classroom_id' => $data['classroom_id']]));
                            $action->success();
                        })
                        ->successNotificationTitle('Đã đổi lớp')
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
