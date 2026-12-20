<?php

namespace App\Modules\AI;

final readonly class RefinementRequest
{
    public function __construct(public string $source, public string $style, public string $intensity, public ?string $model = null) {}

    /** Only the light level corrects mistakes. The others may restructure. */
    public function corrects(): bool
    {
        return $this->intensity === 'Light';
    }

    /** For providers that rewrite the whole text in one answer. */
    public function instructions(): string
    {
        return "Writing style: {$this->style}. ".config("writing.levels.{$this->intensity}.instruction");
    }
}
