<?php

namespace App\Modules\AI;

final readonly class RefinementResult
{
    /** @param list<ParagraphReport> $paragraphs */
    public function __construct(public array $paragraphs, public string $model, public ?int $tokens = null) {}

    /** Pairs paragraphs when a provider answers with the whole text and kept the layout. */
    public static function fromText(string $source, Generation $generation): self
    {
        $before = preg_split('/(\n\s*\n|\n)/', $source, flags: PREG_SPLIT_DELIM_CAPTURE);
        $after = preg_split('/(\n\s*\n|\n)/', $generation->text, flags: PREG_SPLIT_DELIM_CAPTURE);
        if (count($before) !== count($after)) {
            [$before, $after] = [[$source], [$generation->text]];
        }
        $paragraphs = [];
        for ($i = 0; $i < count($before); $i += 2) {
            $paragraphs[] = new ParagraphReport($before[$i], $after[$i], $before[$i + 1] ?? '', $before[$i] === $after[$i] ? 'unchanged' : 'rewritten');
        }

        return new self($paragraphs, $generation->model, $generation->tokens);
    }

    public function text(): string
    {
        return $this->join(fn (ParagraphReport $p): string => $p->text);
    }

    /** Includes rewrites that failed a check, for screens where the author accepts every change. */
    public function suggestedText(): string
    {
        return $this->join(fn (ParagraphReport $p): string => $p->suggestion ?? $p->text);
    }

    /** Paragraphs the provider gave no version of, for example because time ran out. */
    public function unanswered(): int
    {
        return count(array_filter($this->paragraphs, fn (ParagraphReport $p): bool => $p->status === 'kept' && $p->suggestion === null));
    }

    /** @param callable(ParagraphReport): ParagraphReport $change */
    public function map(callable $change): self
    {
        return new self(array_map($change, $this->paragraphs), $this->model, $this->tokens);
    }

    private function join(callable $text): string
    {
        return implode('', array_map(fn (ParagraphReport $p): string => $text($p).$p->separator, $this->paragraphs));
    }
}
