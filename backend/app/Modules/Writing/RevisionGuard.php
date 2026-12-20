<?php

namespace App\Modules\Writing;

use Illuminate\Validation\ValidationException;

final class RevisionGuard
{
    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['text' => $message]);
    }

    public function checkInput(string $text): void
    {
        if (preg_match('/\p{Ll}(?:Introduction|Conclusion|Executive Summary)(?=\s|\p{Lu})/u', $text)) {
            $this->reject('A heading appears inside a word. Check for two drafts pasted together and submit one clean version.');
        }
    }

    private function markers(string $text): array
    {
        $numeric = preg_replace('/\bQ[1-4]\b/i', '', $text);
        preg_match_all('/https?:\/\/[^\s]+|\[[^\]\n]+\]|\([^()\n]*\b(?:19|20)\d{2}[a-z]?[^()\n]*\)|[A-Z]*\d+(?:[.,]\d+)*%?/u', $numeric, $matches);
        $items = $matches[0];
        preg_match_all('/\b(first|second|third|fourth)\s+quarter\b|\bQ([1-4])\b/iu', $text, $quarters, PREG_SET_ORDER);
        foreach ($quarters as $match) {
            $items[] = 'Q'.($match[2] ?? ['first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4][strtolower($match[1])]);
        }
        sort($items, SORT_STRING);

        return $items;
    }

    public function checkOutput(string $source, string $text): void
    {
        $this->checkInput($text);
        $before = preg_replace('/\s+/u', '', $source);
        $after = preg_replace('/\s+/u', '', $text);
        if ($before === $after) {
            $this->reject('No wording changed. Your draft is unchanged. Try another writing mode.');
        }
        if (mb_strlen($before) >= 120 && str_contains($after, $before) && mb_strlen($after) > 1.25 * mb_strlen($before)) {
            $this->reject('The revision repeats the original passage inside a longer text. It was not saved.');
        }
        if (preg_match('/\b(?:a|an|the)\s+-[a-z]{2,}\b/i', $text, $fragment) && ! str_contains($source, $fragment[0])) {
            $this->reject('The revision contains an incomplete word. It was not saved.');
        }
        if ($this->markers($source) !== $this->markers($text)) {
            $this->reject('A number, quarter, link or reference changed. The revision was rejected.');
        }
        // Words within a pattern are interchangeable, so a faithful "may" to "might" still passes.
        foreach (['/\b(?:not|cannot|never|no)\b|n[’\']t\b/iu', '/\b(?:may|might|could)\b/iu', '/\bmust\b/iu', '/\bshould\b/iu'] as $pattern) {
            if (preg_match_all($pattern, $source) !== preg_match_all($pattern, $text)) {
                $this->reject('A word such as “not”, “may” or “must” was added or removed, which could change the claim. The revision was not saved.');
            }
        }
        foreach (['offered', 'unverified', 'unavailable'] as $word) {
            $pattern = '/\b'.$word.'\b/i';
            if (preg_match_all($pattern, $source) > preg_match_all($pattern, $text)) {
                $this->reject("The revision dropped “{$word}”, which could change the claim. It was not saved.");
            }
        }
        preg_match_all("/\b(\p{Lu}[\p{L}]{2,})[’']s\b/u", $source, $names);
        foreach ($names[1] as $name) {
            $pattern = '/\b'.preg_quote($name, '/').'s\b/u';
            if (preg_match_all($pattern, $text) > preg_match_all($pattern, $source)) {
                $this->reject("The revision may have lost an apostrophe in {$name}’s. It was not saved.");
            }
        }
    }
}
