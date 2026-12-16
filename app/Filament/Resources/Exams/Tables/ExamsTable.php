<?php

namespace App\Filament\Resources\Exams\Tables;

use App\Filament\Resources\Exams\Actions\DownloadExamPdfAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExamsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('course.title')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('password')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('duration_minutes')
                    ->label('Duration')
                    ->suffix(' phút')
                    ->placeholder('—'),
                TextColumn::make('groups_count')
                    ->label('Groups')
                    ->counts('groups'),
                TextColumn::make('attempts_count')
                    ->label('Attempts')
                    ->counts('attempts'),
                IconColumn::make('is_published')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('course')
                    ->relationship('course', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                DownloadExamPdfAction::make()->label('PDF'),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
