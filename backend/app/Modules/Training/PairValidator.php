<?php

namespace App\Modules\Training;

use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

final class PairValidator
{
    public function check(array $samples): void
    {
        $pairs = array_map(fn (object $sample): array => [$sample->original, $sample->preferred], $samples);
        $result = Process::path(base_path('../training'))->input(json_encode($pairs, JSON_THROW_ON_ERROR))->timeout(10)->run(['python3', 'dataset.py', '--pairs']);
        $checks = json_decode($result->output(), true);
        abort_unless($result->successful() && is_array($checks) && count($checks) === count($pairs), 503, 'The training validator is unavailable.');
        foreach ($checks as $i => $check) {
            if (isset($check['error'])) {
                throw ValidationException::withMessages(['preferred' => $samples[$i]->source.' — '.$check['error'].' Correct or reject this pair before training.']);
            }
        }
    }
}
