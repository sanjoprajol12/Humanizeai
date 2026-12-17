<?php

namespace App\Modules\AI;

final readonly class Generation
{
    public function __construct(public string $text, public string $model, public ?int $tokens) {}
}
