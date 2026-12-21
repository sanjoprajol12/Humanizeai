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

    private const FAILED = 'Local model failed. Check Node and the model installation.';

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

    public function refine(RefinementRequest $request): RefinementResult
    {
        $personal = $request->model === self::PERSONAL;
        $id = $personal || $request->model === null ? config('writing.local_model') : $request->model;
        // Personal adapters are trained to rewrite, so corrections always use the default model.
        $adapter = auth()->id() && ! $request->corrects() && $id !== $request->model ? app(TrainingRepository::class)->active(auth()->id()) : null;
        abort_if($personal && ! $request->corrects() && ! $adapter, 409, 'No personal model is active. Choose another model.');
        if ($adapter) {
            $output = $this->run($id, [base_path('../training/.venv/bin/python'), base_path('../training/local.py'), 'infer', $adapter], ['source' => $request->source, 'instructions' => $request->instructions()]);

            return RefinementResult::fromText($request->source, $this->generation($output, "Qwen-0.5B-LoRA/$adapter"));
        }
        $output = $this->run($id, $this->script($id), [
            'source' => $request->source, 'style' => $request->style, 'intensity' => $request->intensity, 'settings' => config('writing.inference'),
        ]);
        abort_unless(is_array($output['paragraphs'] ?? null) && $output['paragraphs'], 503, self::FAILED);

        return new RefinementResult(array_map(fn (array $p): ParagraphReport => new ParagraphReport(...$p), $output['paragraphs']), self::name($id));
    }

    /** One free rewrite without checks, used to build training pairs. */
    public function draft(string $source, string $instructions): Generation
    {
        $id = config('writing.local_model');

        return $this->generation($this->run($id, $this->script($id), compact('source', 'instructions')), self::name($id));
    }

    private function script(string $id): array
    {
        return [config('writing.node'), base_path('../ai-service/refine.mjs'), $id];
    }

    private function generation(array $output, string $model): Generation
    {
        $text = $output['text'] ?? null;
        abort_unless(is_string($text) && trim($text) !== '', 503, self::FAILED);

        return new Generation(trim($text), $model, null);
    }

    private function run(string $id, array $command, array $input): array
    {
        abort_unless(self::installed($id), 503, 'Install the local model and runtime first.');
        // The pipeline stops itself after the configured time, so leave room for loading and closing.
        $timeout = config('writing.inference.seconds') + 20;
        $lock = Cache::lock('writing-local-model', $timeout + 15);
        try {
            // Training drafts release the model between passages, so a short wait is usually enough.
            $lock->block(60);
        } catch (LockTimeoutException) {
            abort(429, 'Local model is busy. Please try again shortly.');
        }
        try {
            $result = Process::timeout($timeout)->input(json_encode($input, JSON_THROW_ON_ERROR))->run($command);
            if ($result->exitCode() === 2) {
                throw ValidationException::withMessages(['text' => 'This passage exceeds the local model context. Try fewer paragraphs.']);
            }
            abort_unless($result->successful(), 503, self::FAILED);

            return json_decode($result->output(), true) ?? [];
        } catch (ProcessTimedOutException) {
            abort(504, 'Local processing timed out. Try a shorter passage.');
        } finally {
            $lock->release();
        }
    }
}
