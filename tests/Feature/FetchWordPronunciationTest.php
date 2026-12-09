<?php

use App\Filament\Resources\Words\Pages\EditWord;
use App\Jobs\FetchWordIpa;
use App\Jobs\GenerateWordAudio;
use App\Models\User;
use App\Models\Word;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function oxfordEntry(string $ukIpa = '/ˈæpl/', string $usIpa = '/ˈæpl/'): string
{
    return <<<HTML
        <div class="webtop"><div class="phonetics">
        <div class="phons_br" geo="br"><div class="sound pron-uk" data-src-mp3="https://www.oxfordlearnersdictionaries.com/media/uk/apple__gb_5.mp3"> </div><span class="phon">{$ukIpa}</span></div>
        <div class="phons_n_am" geo="n_am"><div class="sound pron-us" data-src-mp3="https://www.oxfordlearnersdictionaries.com/media/us/apple__us_1.mp3"> </div><span class="phon">{$usIpa}</span></div>
        </div></div>
        HTML;
}

function fakeOxford(): void
{
    config([
        'services.oxford_learners.enabled' => true,
        'services.azure_speech' => ['key' => 'speech-key', 'region' => 'southeastasia', 'endpoint' => null, 'voice' => 'en-US-AnaNeural', 'voice_style' => null],
    ]);

    Http::fake([
        '*/definition/english/apple?q=*' => Http::response(oxfordEntry('/ˈæpl/', '/ˈæpəl/')),
        '*/definition/english/*' => Http::response('Word not found', 404),
        '*.tts.speech.microsoft.com/*' => Http::response('azure-bytes'),
    ]);
}

describe('observer', function () {
    it('queues the IPA and the audio jobs when a word is created', function () {
        Queue::fake();

        $word = Word::factory()->create();

        Queue::assertPushed(FetchWordIpa::class, fn ($job) => $job->word->is($word) && ! $job->overwrite);
        Queue::assertPushed(GenerateWordAudio::class, fn ($job) => $job->word->is($word) && ! $job->overwrite);
    });

    it('spaces the IPA lookups of words created together by 2 to 10 whole seconds', function () {
        Queue::fake();
        Cache::flush();

        Word::factory()->count(3)->create();

        $delays = Queue::pushed(FetchWordIpa::class)->map(fn ($job) => $job->delay->getTimestamp())->values();

        expect($delays[1] - $delays[0])->toBeBetween(2, 10)->and($delays[2] - $delays[1])->toBeBetween(2, 10);
    });

    it('queues overwriting jobs only when the word itself changes', function () {
        $word = Word::factory()->create(['word' => 'apple']);
        Queue::fake();

        $word->update(['image' => 'words/apple.jpg']);
        Queue::assertNothingPushed();

        $word->update(['word' => 'apples']);
        Queue::assertPushed(FetchWordIpa::class, fn ($job) => $job->overwrite);
        Queue::assertPushed(GenerateWordAudio::class, fn ($job) => $job->overwrite);
    });
});

describe('IPA job', function () {
    it('fills the IPA from the dictionary', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple', 'ipa_us' => null, 'ipa_uk' => null]);
        fakeOxford();

        FetchWordIpa::dispatchSync($word);

        expect($word->fresh())->ipa_us->toBe('/ˈæpəl/')->ipa_uk->toBe('/ˈæpl/');
    });

    it('keeps the IPA already there unless told to overwrite', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple', 'ipa_us' => '/a/', 'ipa_uk' => '/b/']);
        fakeOxford();

        FetchWordIpa::dispatchSync($word);
        expect($word->fresh()->ipa_us)->toBe('/a/');

        FetchWordIpa::dispatchSync($word, overwrite: true);
        expect($word->fresh()->ipa_us)->toBe('/ˈæpəl/');
    });

    it('leaves the IPA empty when the dictionary has no entry for the word', function () {
        $word = Word::factory()->create(['word' => 'zzzqqx', 'slug' => 'zzzqqx', 'ipa_us' => null]);
        fakeOxford();

        FetchWordIpa::dispatchSync($word);

        expect($word->fresh()->ipa_us)->toBeNull();
    });

    it('falls back to the numbered homograph entry when the plain slug is not found', function () {
        $word = Word::factory()->create(['word' => 'bank', 'slug' => 'bank', 'ipa_us' => null, 'ipa_uk' => null]);
        Http::fake(['*/definition/english/bank_1?q=*' => Http::response(oxfordEntry('/bæŋk/', '/bæŋk/'))]);
        fakeOxford();

        FetchWordIpa::dispatchSync($word);

        expect($word->fresh())->ipa_us->toBe('/bæŋk/');
    });

    it('asks for the page like a browser: an HTML Accept header and the ?q= of the site links', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple']);
        fakeOxford();

        FetchWordIpa::dispatchSync($word);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'oxfordlearnersdictionaries.com/definition/english/apple?q=apple')
            && str_contains($request->header('Accept')[0], 'text/html')
            && ! str_contains($request->header('Accept')[0], 'application/json')
            && $request->hasHeader('Referer'));
    });

    it('tries the numbered entry directly when the plain slug is turned away by the firewall', function () {
        $word = Word::factory()->create(['word' => 'matter', 'slug' => 'matter', 'ipa_us' => null, 'ipa_uk' => null]);
        Http::fake([
            '*/definition/english/matter_1*' => Http::response(oxfordEntry('/ˈmætə(r)/', '/ˈmætər/')),
            '*/definition/english/matter*' => Http::response('blocked', 403),
        ]);
        fakeOxford();

        FetchWordIpa::dispatchSync($word);

        expect($word->fresh())->ipa_uk->toBe('/ˈmætə(r)/')->ipa_us->toBe('/ˈmætər/');
    });

    it('fails the job so it is retried when the dictionary errors', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple', 'ipa_us' => null]);
        Http::fake(['*/definition/english/*' => Http::response('blocked', 403)]);
        fakeOxford();

        expect(fn () => FetchWordIpa::dispatchSync($word))->toThrow(RequestException::class);
        expect($word->fresh()->ipa_us)->toBeNull();
    });

    it('does nothing when the lookup is disabled', function () {
        $word = Word::factory()->create();
        config(['services.oxford_learners.enabled' => false]);
        Http::fake();

        FetchWordIpa::dispatchSync($word);

        Http::assertNothingSent();
    });
});

describe('audio job', function () {
    beforeEach(function () {
        Storage::fake('public');
    });

    it('reads the word with Azure in both accents, with an adult voice', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple']);
        fakeOxford();

        GenerateWordAudio::dispatchSync($word);

        expect(Storage::disk('public')->get('audio/us/apple.mp3'))->toBe('azure-bytes')
            ->and(Storage::disk('public')->get('audio/uk/apple.mp3'))->toBe('azure-bytes');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'tts.speech')
            && preg_match('/<voice name="en-US-(Jenny|Guy|Aria|Davis|Jane|Jason|Sara|Tony)Neural">/', $request->body()) === 1
            && str_contains($request->body(), 'xml:lang="en-US"'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'tts.speech')
            && preg_match('/<voice name="en-GB-(Sonia|Ryan|Libby|Thomas)Neural">/', $request->body()) === 1
            && str_contains($request->body(), 'xml:lang="en-GB"'));
    });

    it('keeps the audio already there unless told to overwrite', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple']);
        Storage::disk('public')->put('audio/us/apple.mp3', 'old');
        Storage::disk('public')->put('audio/uk/apple.mp3', 'old');
        fakeOxford();

        GenerateWordAudio::dispatchSync($word);
        expect(Storage::disk('public')->get('audio/us/apple.mp3'))->toBe('old');

        GenerateWordAudio::dispatchSync($word, overwrite: true);
        expect(Storage::disk('public')->get('audio/us/apple.mp3'))->toBe('azure-bytes');
    });

    it('does nothing when Azure is not configured', function () {
        $word = Word::factory()->create();
        config(['services.azure_speech.key' => null]);
        Http::fake();

        GenerateWordAudio::dispatchSync($word);

        Http::assertNothingSent();
    });

    it('retries the job when Azure gives no audio', function () {
        $word = Word::factory()->create(['word' => 'apple', 'slug' => 'apple']);
        Http::fake(['*.tts.speech.microsoft.com/*' => Http::response('', 500)]);
        fakeOxford();

        expect(fn () => GenerateWordAudio::dispatchSync($word))->toThrow(RuntimeException::class);
    });
});

it('picks the US or the UK pronunciation at random among the saved files', function () {
    Storage::fake('public');
    $word = Word::factory()->create(['word' => 'apple']);

    expect($word->random_audio_url)->toBeNull();

    Storage::disk('public')->put("audio/us/{$word->slug}.mp3", 'US');

    expect($word->random_audio_url)->toBe($word->audio_us_url);

    Storage::disk('public')->put("audio/uk/{$word->slug}.mp3", 'UK');

    $picked = collect(range(1, 40))->map(fn (): ?string => $word->random_audio_url)->unique();

    expect($picked->sort()->values()->all())->toBe(collect([$word->audio_us_url, $word->audio_uk_url])->sort()->values()->all());
});

it('regenerates the audio from the word page without touching the IPA', function () {
    $word = Word::factory()->create(['ipa_us' => '/x/']);
    Queue::fake();

    $this->actingAs(User::factory()->create());

    Livewire::test(EditWord::class, ['record' => $word->getKey()])
        ->callAction('regenerateAudio');

    Queue::assertPushed(GenerateWordAudio::class, fn (GenerateWordAudio $job): bool => $job->word->is($word) && $job->overwrite);
    Queue::assertNotPushed(FetchWordIpa::class);
});

it('regenerates the IPA from the word page without touching the audio', function () {
    $word = Word::factory()->create(['ipa_us' => '/x/']);
    Queue::fake();

    $this->actingAs(User::factory()->create());

    Livewire::test(EditWord::class, ['record' => $word->getKey()])
        ->callAction('regenerateIpa');

    Queue::assertPushed(FetchWordIpa::class, fn (FetchWordIpa $job): bool => $job->word->is($word) && $job->overwrite);
    Queue::assertNotPushed(GenerateWordAudio::class);
});
