<?php

namespace App\Jobs;

use App\Models\Word;
use App\Services\OxfordLearnersPronunciation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;

class FetchWordIpa implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  bool  $overwrite  Replace the IPA already there; otherwise only the missing accents are filled.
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
     * Fetch the IPA of each accent from Oxford Learner's Dictionaries. Does nothing when the lookup is disabled or the
     * dictionary has no entry for the word; a dictionary error is logged and the job is retried.
     */
    public function handle(OxfordLearnersPronunciation $dictionary): void
    {
        if (! $dictionary->isEnabled()) {
            return;
        }

        try {
            $pronunciations = $dictionary->lookup($this->word->word);
        } catch (RequestException $exception) {
            Log::warning("Oxford IPA lookup failed for the word {$this->word->id} ({$this->word->word}): {$exception->getMessage()}");

            throw $exception;
        }

        if ($pronunciations === null) {
            Log::info("Oxford has no IPA for the word {$this->word->id} ({$this->word->word}).");

            return;
        }

        foreach ($pronunciations as $accent => $pronunciation) {
            $ipaColumn = "ipa_{$accent}";

            if ($pronunciation['ipa'] !== null && ($this->overwrite || blank($this->word->{$ipaColumn}))) {
                $this->word->{$ipaColumn} = $pronunciation['ipa'];
            }
        }

        $this->word->save();
    }
}
