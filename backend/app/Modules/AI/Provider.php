<?php

namespace App\Modules\AI;

interface Provider
{
    public function refine(RefinementRequest $request): RefinementResult;
}
