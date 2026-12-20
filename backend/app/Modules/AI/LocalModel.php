<?php

namespace App\Modules\AI;

use App\Modules\Training\TrainingRepository;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;

final class LocalModel implements Provider
{
    public const PERSONAL = 'personal';

    private static function definition(?string $id = null): ?array
    {
        return config('writing.local_models')[$id ?? config('writing.local_model')] ?? null;
    }

    public static function name(?string $id = null): ?string
    {
        return self::definition($id)['name'] ?? null;
    }

    /** @return list<string> */
    public static function available(): array
    {
        return array_values(array_filter(array_map(strval(...), array_keys(config('writing.local_models'))), self::installed(...)));
    }

    public static function installed(?string $id = null): bool
    {
        $model = self::definition($id);
        if (! $model) {
            return false;
        }
        $path = base_path('../ai-service/models/'.$model['file']);

        return is_readable($path) && filesize($path) === $model['bytes'] && is_dir(base_path('../ai-service/node_modules/node-llama-cpp'));
    }

    public function refine(string $source, string $instructions, ?string $model = null): Generation
    {
        $id = $model === null || $model === self::PERSONAL ? config('writing.local_model') : $model;
        abort_unless(self::installed($id), 503, 'Install the local model and runtime first.');
        // Personal adapters are trained to rewrite, so corrections always use the default model.
        $light = str_contains($instructions, config('writing.intensities.Light'));
        $adapter = auth()->id() && ! $light && $id !== $model ? app(TrainingRepository::class)->active(auth()->id()) : null;
        abort_if($model === self::PERSONAL && ! $light && ! $adapter, 409, 'No personal model is active. Choose another model.');
        $command = $adapter ? [base_path('../training/.venv/bin/python'), base_path('../training/local.py'), 'infer', $adapter] : [config('writing.node'), base_path('../ai-service/refine.mjs'), $id];
        $lock = Cache::lock('writing-local-model', 135);
        try {
            // Training drafts release the model between passages, so a short wait is usually enough.
            $lock->block(60);
        } catch (LockTimeoutException) {
            abort(429, 'Local model is busy. Please try again shortly.');
        }
        try {
            $result = Process::timeout(120)->input(json_encode(compact('source', 'instructions'), JSON_THROW_ON_ERROR))->run($command);
            if ($result->exitCode() === 2) {
                throw ValidationException::withMessages(['text' => 'This passage exceeds the local model context. Try fewer paragraphs.']);
            }
            $text = json_decode($result->output(), true)['text'] ?? null;
            abort_unless($result->successful() && is_string($text) && trim($text) !== '', 503, 'Local model failed. Check Node and the model installation.');

            return new Generation(trim($text), $adapter ? "Qwen-0.5B-LoRA/$adapter" : self::name($id), null);
        } catch (ProcessTimedOutException) {
            abort(504, 'Local processing timed out. Try a shorter passage.');
        } finally {
            $lock->release();
        }
    }
}
