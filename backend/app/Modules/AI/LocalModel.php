<?php

namespace App\Modules\AI;

use App\Modules\Training\TrainingRepository;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

final class LocalModel implements Provider
{
    private static function definition(): ?array
    {
        return config('writing.local_models')[config('writing.local_model')] ?? null;
    }

    public static function name(): ?string
    {
        return self::definition()['name'] ?? null;
    }

    public static function installed(): bool
    {
        $model = self::definition();
        if (! $model) {
            return false;
        }
        $path = base_path('../ai-service/models/'.$model['file']);

        return is_readable($path) && filesize($path) === $model['bytes'] && is_dir(base_path('../ai-service/node_modules/node-llama-cpp'));
    }

    public function refine(string $source, string $instructions): Generation
    {
        abort_unless(self::installed(), 503, 'Install the local model and runtime first.');
        $adapter = auth()->id() ? app(TrainingRepository::class)->active(auth()->id()) : null;
        $command = $adapter ? [base_path('../training/.venv/bin/python'), base_path('../training/local.py'), 'infer', $adapter] : [config('writing.node'), base_path('../ai-service/refine.mjs'), config('writing.local_model')];
        $lock = Cache::lock('writing-local-model', 135);
        abort_unless($lock->get(), 429, 'Local model is busy. Please try again shortly.');
        try {
            $result = Process::timeout(120)->input(json_encode(compact('source', 'instructions'), JSON_THROW_ON_ERROR))->run($command);
            if ($result->exitCode() === 2) {
                throw ValidationException::withMessages(['text' => 'This passage exceeds the local model context. Try fewer paragraphs.']);
            }
            $text = json_decode($result->output(), true)['text'] ?? null;
            abort_unless($result->successful() && is_string($text) && trim($text) !== '', 503, 'Local model failed. Check Node and the model installation.');

            return new Generation(trim($text), $adapter ? "Qwen-0.5B-LoRA/$adapter" : self::name(), null);
        } catch (ProcessTimedOutException) {
            abort(504, 'Local processing timed out. Try a shorter passage.');
        } finally {
            $lock->release();
        }
    }
}
