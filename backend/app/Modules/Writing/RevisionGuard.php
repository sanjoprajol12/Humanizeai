<?php

namespace App\Modules\Writing;

use App\Modules\AI\ParagraphReport;
use App\Modules\AI\RefinementResult;
use Illuminate\Validation\ValidationException;

final class RevisionGuard
{
    private const SPLICED = '/\p{Ll}(?:Introduction|Conclusion|Executive Summary)(?=\s|\p{Lu})/u';

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['text' => $message]);
    }

    public function checkInput(string $text): void
    {
        if (preg_match(self::SPLICED, $text)) {
            $this->reject('A heading appears inside a word. Check for two drafts pasted together and submit one clean version.');
        }
    }

    /** Keeps the author's paragraph, with the reason and the rejected rewrite, wherever a rule is broken. */
    public function review(RefinementResult $result): RefinementResult
    {
        return $result->map(function (ParagraphReport $paragraph): ParagraphReport {
            $problems = $paragraph->status === 'rewritten' ? $this->problems($paragraph->source, $paragraph->text) : [];

            return $problems ? $paragraph->keepSource($problems) : $paragraph;
        });
    }

    /** Rejects the whole text at the first problem. */
    public function checkOutput(string $source, string $text): void
    {
        if (preg_replace('/\s+/u', '', $source) === preg_replace('/\s+/u', '', $text)) {
            $this->reject('No wording changed. Your draft is unchanged. Try another writing mode.');
        }
        foreach ($this->problems($source, $text) as $problem) {
            $this->reject($problem);
        }
    }

    /**
     * The final word on every provider. ai-service/checks.mjs repeats these rules so it can retry,
     * and check-cases.json tests both.
     *
     * @return list<string>
     */
    public function problems(string $source, string $text): array
    {
        $found = [];
        if (preg_match(self::SPLICED, $text)) {
            $found[] = 'A heading appears inside a word.';
        }
        $before = preg_replace('/\s+/u', '', $source);
        $after = preg_replace('/\s+/u', '', $text);
        if (mb_strlen($before) >= 120 && str_contains($after, $before) && mb_strlen($after) > 1.25 * mb_strlen($before)) {
            $found[] = 'It repeats the original passage inside a longer text.';
        }
        if (preg_match('/\b(?:a|an|the)\s+-[a-z]{2,}\b/i', $text, $fragment) && ! str_contains($source, $fragment[0])) {
            $found[] = 'It contains an incomplete word.';
        }
        $facts = [$this->facts($source), $this->facts($text)];
        if ($lost = $this->without($facts[0], $facts[1])) {
            $found[] = 'Missing or changed: '.implode(', ', $lost).'.';
        }
        if ($extra = $this->without($facts[1], $facts[0])) {
            $found[] = 'Added: '.implode(', ', $extra).'.';
        }
        if ($gone = $this->missingNames($source, $text)) {
            $found[] = 'Missing names: '.implode(', ', $gone).'.';
        }
        if ($invented = $this->missingNames($text, $source)) {
            $found[] = 'Names that were not in your text: '.implode(', ', $invented).'.';
        }
        // Words within a pattern are interchangeable, so a faithful "may" to "might" still passes.
        foreach (['not, never or no' => '/\b(?:not|cannot|never|no)\b|n[’\']t\b/iu', 'may, might or could' => '/\b(?:may|might|could)\b/iu', 'must' => '/\bmust\b/iu', 'should' => '/\bshould\b/iu'] as $label => $pattern) {
            $change = $this->gained($source, $text, $pattern);
            // "I can" becoming "I could" is a tense correction, not a new doubt.
            $tense = $label === 'may, might or could' && $change > 0
                && $change <= $this->gained($source, $text, '/\bcould\b/iu')
                && $change <= -$this->gained($source, $text, '/\bcan\b/iu');
            if ($change && ! $tense) {
                $found[] = "A word such as $label was ".($change > 0 ? 'added' : 'removed').', which could change the claim.';
            }
        }
        foreach (['offered', 'unverified', 'unavailable'] as $word) {
            $pattern = '/\b'.$word.'\b/i';
            if (preg_match_all($pattern, $source) > preg_match_all($pattern, $text)) {
                $found[] = "“{$word}” was dropped, which could change the claim.";
            }
        }

        return $found;
    }

    private function gained(string $source, string $text, string $pattern): int
    {
        return preg_match_all($pattern, $text) - preg_match_all($pattern, $source);
    }

    /** @return list<string> links, references, quotations, quarters and numbers */
    private function facts(string $text): array
    {
        $found = [];
        $patterns = [
            '/https?:\/\/[^\s)\]]+/u' => fn (array $m): string => rtrim($m[0], '.,;:!?'),
            '/\[[^\]\n]+\]/u' => fn (array $m): string => $m[0],
            '/\([^()\n]*\b(?:19|20)\d{2}[a-z]?[^()\n]*\)/u' => fn (array $m): string => $m[0],
            '/["“]([^"“”\n]{2,300})["”]/u' => fn (array $m): string => '“'.rtrim($m[1], '.,;:!?').'”',
            '/\b(first|second|third|fourth)\s+quarter\b|\bQ([1-4])\b/iu' => fn (array $m): string => 'Q'.($m[2] ?? ['first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4][strtolower($m[1])]),
            '/[A-Z]*\d+(?:[.,]\d+)*%?/u' => fn (array $m): string => $m[0],
        ];
        foreach ($patterns as $pattern => $value) {
            $text = preg_replace_callback($pattern, function (array $match) use (&$found, $value): string {
                $found[] = $value($match);

                return ' ';
            }, $text);
        }

        return $found;
    }

    /** @return list<string> items of the first list that the second does not have, counting repeats */
    private function without(array $list, array $other): array
    {
        return array_values(array_filter($list, function (string $item) use (&$other): bool {
            $at = array_search($item, $other, true);
            if ($at === false) {
                return true;
            }
            unset($other[$at]);

            return false;
        }));
    }

    /** @return list<string> capitalised words inside a sentence of the first text that the second lacks */
    private function missingNames(string $from, string $in): array
    {
        preg_match_all('/(?<=[^.!?:\n]\s)(?!Q[1-4]\b)\p{Lu}[\p{L}\p{N}]+/u', $from, $names);

        return array_values(array_filter(array_unique($names[0]), function (string $name) use ($in): bool {
            // "Asia" and "Asian", or "Nepal" and "Nepali", are forms of the same name.
            $forms = '(?:n|an|ian|i|ese)';
            $base = preg_replace("/(?<=\p{L}{4})$forms$/u", '', $name);

            return ! preg_match("/(?<![\p{L}\p{N}])(?:$name|$base)$forms?(?![\p{L}\p{N}])/iu", $in);
        }));
    }
}
