<?php

namespace App\Observers;

use App\Jobs\FetchWordIpa;
use App\Jobs\GenerateWordAudio;
use App\Models\Word;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class WordObserver implements ShouldHandleEventsAfterCommit
{
    private const SLOT_CACHE_KEY = 'fetch-word-pronunciation:next-slot';

    /**
     * Range of seconds, picked at random, between two fetches, so the dictionary is not flooded when many words are created at once.
     */
    private const MIN_SECONDS_BETWEEN_FETCHES = 2;

    private const MAX_SECONDS_BETWEEN_FETCHES = 10;

    /**
     * Queue the IPA and the audio jobs of a new word; the IPA one waits a random 2-10 seconds after the previous queued word, as it asks the dictionary.
     */
    public function created(Word $word): void
    {
        FetchWordIpa::dispatch($word)->delay($this->nextFetchTime());
        GenerateWordAudio::dispatch($word);
    }

    /**
     * Fetch the IPA and audio again when the word itself was edited, as the old ones no longer match it.
     */
    public function updated(Word $word): void
    {
        if ($word->wasChanged('word')) {
            FetchWordIpa::dispatch($word, overwrite: true);
            GenerateWordAudio::dispatch($word, overwrite: true);
        }
    }

    /**
     * Reserve the next free time slot, 2-10 seconds after the previous reserved one.
     */
    private function nextFetchTime(): Carbon
    {
        $timestamp = Cache::lock(self::SLOT_CACHE_KEY.':lock', 5)->block(5, function (): int {
            $slot = max(now()->getTimestamp(), (int) Cache::get(self::SLOT_CACHE_KEY, 0));

            Cache::put(self::SLOT_CACHE_KEY, $slot + random_int(self::MIN_SECONDS_BETWEEN_FETCHES, self::MAX_SECONDS_BETWEEN_FETCHES), 3600);

            return $slot;
        });

        return Carbon::createFromTimestamp($timestamp);
    }
}
