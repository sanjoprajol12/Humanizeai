<?php

namespace App\Modules\AI;

final readonly class ParagraphReport
{
    /**
     * @param  'rewritten'|'unchanged'|'kept'|'heading'  $status  "kept" means a rewrite failed a check
     * @param  list<string>  $reasons  why the author's text was kept
     * @param  list<string>  $warnings  what the author should check in an accepted rewrite
     * @param  ?string  $suggestion  the rewrite that was not used, so it is never lost
     */
    public function __construct(
        public string $source,
        public string $text,
        public string $separator = '',
        public string $status = 'rewritten',
        public int $attempts = 1,
        public array $reasons = [],
        public array $warnings = [],
        public ?string $suggestion = null,
    ) {}

    /** @param list<string> $reasons */
    public function keepSource(array $reasons): self
    {
        return new self($this->source, $this->source, $this->separator, 'kept', $this->attempts, $reasons, [], $this->text);
    }
}
