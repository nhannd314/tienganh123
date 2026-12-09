<?php

namespace App\Jobs;

use App\Models\Word;
use App\Services\AzureTextToSpeech;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GenerateWordAudio implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  bool  $overwrite  Replace the audio files already there; otherwise only the missing ones are made.
     */
    public function __construct(public Word $word, public bool $overwrite = false) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120];
    }

    /**
     * Read the word aloud in each accent with Azure. Does nothing when Azure is not configured; an accent Azure fails
     * to read makes the job retry.
     */
    public function handle(AzureTextToSpeech $speech): void
    {
        if (! $speech->isConfigured()) {
            return;
        }

        $disk = Storage::disk('public');
        $failed = false;

        foreach (['us', 'uk'] as $accent) {
            $path = "audio/{$accent}/{$this->word->slug}.mp3";

            if (! $this->overwrite && $disk->exists($path)) {
                continue;
            }

            $mp3 = $speech->synthesize($this->word->word, $speech->wordVoice($accent, $this->word->id));

            if ($mp3 === null) {
                $failed = true;

                continue;
            }

            $disk->put($path, $mp3);
        }

        if ($failed) {
            throw new RuntimeException("Azure did not return audio for every accent of the word {$this->word->id}.");
        }
    }
}
