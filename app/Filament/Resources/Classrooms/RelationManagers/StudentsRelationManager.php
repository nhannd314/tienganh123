<?php

namespace App\Filament\Resources\Classrooms\RelationManagers;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The learners of the classroom with their points, best first. A learner is put in a classroom from the Users resource.
 */
class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Học sinh';

    protected static ?string $recordTitleAttribute = 'name';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->where('role', '!=', UserRole::Admin))
            ->columns([
                ImageColumn::make('avatar')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Học sinh')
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
            ])
            ->defaultSort('lesson_scores_sum_score', 'desc')
            ->recordUrl(fn (User $record): string => UserResource::getUrl('edit', ['record' => $record]));
    }
}
