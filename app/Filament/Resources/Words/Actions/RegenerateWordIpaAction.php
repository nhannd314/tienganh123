<?php

namespace App\Filament\Resources\Words\Actions;

use App\Jobs\FetchWordIpa;
use App\Models\Word;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class RegenerateWordIpaAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'regenerateIpa';
    }

    /**
     * Queue a job that looks the word up in the dictionary again, replacing the US and UK IPA (the audio stays as it is).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label('Regenerate IPA')
            ->icon('heroicon-o-language')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('The US and UK IPA of this word will be fetched again from the dictionary and replace the current ones.')
            ->action(function (Word $record): void {
                FetchWordIpa::dispatch($record, overwrite: true);

                Notification::make()
                    ->title('IPA regeneration queued')
                    ->success()
                    ->send();
            });
    }
}
