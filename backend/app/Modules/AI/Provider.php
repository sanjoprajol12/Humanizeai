<?php

namespace App\Modules\AI;

interface Provider
{
    public function refine(string $source, string $instructions): Generation;
}
