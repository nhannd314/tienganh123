<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * A printable vocabulary test made from a typed word list: the Vietnamese meanings are shown and the students write the
 * English words. Each paper code has the words in its own random order.
 *
 * A word is typed on its own line as "apple [n] quả táo", the format the vocabulary pages copy; a word with several
 * meanings carries each with its part of speech, e.g. "run [v] chạy [n] sự chạy".
 */
class VocabularyTestPaper
{
    public const MAX_WORDS = 200;

    public const MAX_PAPERS = 10;

    /**
     * The code of the first paper; the next ones follow (101, 102...).
     */
    public const FIRST_CODE = 101;

    /**
     * The words parsed from the typed lines, with the lines that do not follow the format. Blank lines are skipped.
     *
     * @return array{words: list<array{word: string, meaning: string}>, invalid: list<string>}
     */
    public function parse(?string $lines): array
    {
        $words = [];
        $invalid = [];

        foreach (preg_split('/\R/u', (string) $lines) as $line) {
            $line = Str::squish($line);

            if ($line === '') {
                continue;
            }

            $word = $this->parseLine($line);

            if ($word === null) {
                $invalid[] = $line;
            } else {
                $words[] = $word;
            }
        }

        return ['words' => $words, 'invalid' => $invalid];
    }

    /**
     * One paper per code, each with all the words shuffled on its own.
     *
     * @param  list<array{word: string, meaning: string}>  $words
     * @return list<array{code: int, words: list<array{word: string, meaning: string}>}>
     */
    public function papers(array $words, int $count): array
    {
        return array_map(fn (int $index): array => [
            'code' => self::FIRST_CODE + $index,
            'words' => collect($words)->shuffle()->values()->all(),
        ], range(0, max(1, $count) - 1));
    }

    /**
     * "run [v] chạy [n] sự chạy" gives the word "run" and the meaning "(v) chạy\n(n) sự chạy", one meaning per line as
     * Word::allMeaningsLabel shows it; null when the word or a meaning is missing.
     *
     * @return array{word: string, meaning: string}|null
     */
    private function parseLine(string $line): ?array
    {
        if (! preg_match('/^([^\[\]]+?)\s*(\[.*)$/u', $line, $parts)) {
            return null;
        }

        if (! preg_match_all('/\[([^\[\]]+)\]\s*([^\[\]]+)/u', $parts[2], $meanings, PREG_SET_ORDER)) {
            return null;
        }

        $matched = implode('', array_column($meanings, 0));

        if (Str::squish($matched) !== Str::squish($parts[2])) {
            return null;
        }

        return [
            'word' => trim($parts[1]),
            'meaning' => collect($meanings)->map(fn (array $meaning): string => '('.trim($meaning[1]).') '.trim($meaning[2]))->implode("\n"),
        ];
    }
}
