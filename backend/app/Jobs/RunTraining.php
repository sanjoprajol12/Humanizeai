<?php

namespace App\Jobs;

use App\Modules\AI\LocalModel;
use App\Modules\Training\ArticleSource;
use App\Modules\Training\PairValidator;
use App\Modules\Training\TrainingRepository;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class RunTraining implements ShouldQueue
{
    use Queueable;

    public int $timeout = 10800;

    public int $tries = 1;

    public const BATCH = 100;

    public function __construct(public int $user, public string $id, public ?string $source = null, public array $passages = []) {}

    /** @return iterable<array{string, string}> source and human-written passage */
    private function candidates(string $action, TrainingRepository $repo, ArticleSource $articles): iterable
    {
        if ($action === 'document') {
            foreach ($this->passages as $text) {
                yield [$this->source, $text];
            }

            return;
        }
        $this->status('running', 'Finding human writing from before 2019');
        $used = $repo->samples($this->user)->pluck('source')->all();
        foreach ($articles->library($this->source ?? '', $used) as $url => $text) {
            yield [$url, $text];
        }
    }

    private function status(string $status, string $message, ?array $metrics = null): void
    {
        app(TrainingRepository::class)->runs($this->user)->where('id', $this->id)->update(['status' => $status, 'message' => $message, 'metrics' => $metrics ? json_encode($metrics) : null, 'updated_at' => now()]);
    }

    public function failed(?Throwable $e): void
    {
        $this->status('failed', 'Job stopped. Check the worker, memory and local model files.');
    }

    public function handle(TrainingRepository $repo, ArticleSource $articles, LocalModel $model): void
    {
        $run = $repo->runs($this->user)->where('id', $this->id)->first();
        if (! $run || $run->status !== 'queued') {
            return;
        }
        $this->status('running', 'Starting local job');
        if ($run->action !== 'train') {
            $count = 0;
            $limit = self::BATCH;
            $stop = now()->addMinutes(150);
            foreach ($this->candidates($run->action, $repo, $articles) as [$source, $article]) {
                if (now()->gte($stop)) {
                    break;
                }
                $this->status('running', 'Writing AI draft • '.Str::limit($source, 120)." • $count of $limit pairs");
                try {
                    // Someone may be using the writer. Wait instead of losing the passage.
                    $draft = retry(3, fn () => $model->refine($article, 'Write this passage again as an AI assistant would. Use different wording and sentence structure in every sentence. Keep the meaning, names, numbers, dates and references.'), 5000,
                        fn (Throwable $e): bool => $e instanceof HttpException && $e->getStatusCode() === 429);
                    app(PairValidator::class)->check([(object) ['source' => $source, 'original' => $draft->text, 'preferred' => $article]]);
                } catch (HttpException|ValidationException) {
                    // One slow or inaccurate draft should not lose the rest of the batch.
                    continue;
                }
                $repo->add($this->user, $source, $draft->text, $article, $draft->model);
                if (++$count >= $limit) {
                    break;
                }
            }
            $this->status($count ? 'review' : 'failed', $count ? "Review $count new pairs. Approve only accurate rewrites." : 'No new pairs. Check the network and local model, or try another source.');

            return;
        }
        $folder = base_path('../training/runs/'.$this->id);
        if (! is_dir($folder)) {
            mkdir($folder, 0700, true);
        }
        $csv = fopen($folder.'/pairs.csv', 'x');
        fputcsv($csv, ['document_id', 'split', 'original', 'preferred', 'source', 'permission', 'reviewer', 'status'], escape: '');
        foreach ($repo->samples($this->user)->where('status', 'approved')->orderBy('id')->get() as $sample) {
            fputcsv($csv, [hash('sha256', $sample->source), $sample->split, $sample->original, $sample->preferred, $sample->source, 'granted', $this->user, 'approved'], escape: '');
        }
        fclose($csv);
        $this->status('running', 'Validating dataset and loading Qwen 0.5B');
        $lock = Cache::lock('writing-local-model', 10800);
        try {
            $lock->block(60);
        } catch (LockTimeoutException) {
            $this->status('failed', 'Local AI busy. Start again after the current request.');

            return;
        }
        try {
            $buffer = '';
            $result = Process::path(base_path('../training'))->timeout(10500)->run(['.venv/bin/python', 'local.py', 'train', $this->id], function ($type, $chunk) use (&$buffer) {
                if ($type !== 'out') {
                    return;
                }
                $buffer .= $chunk;
                while (($pos = strpos($buffer, "\n")) !== false) {
                    $data = json_decode(substr($buffer, 0, $pos), true);
                    $buffer = substr($buffer, $pos + 1);
                    if (isset($data['step'])) {
                        $this->status('running', "Training • {$data['step']} / {$data['total']} examples");
                    }
                }
            });
            $lines = explode("\n", trim($result->output()));
            $last = json_decode(end($lines), true);
            if (! $result->successful() || empty($last['metrics'])) {
                $this->status('failed', $last['error'] ?? 'Training failed. Check the CPU checkpoint, Python environment and worker memory.');

                return;
            }
            $this->status('ready','Candidate evaluated. Review validation loss before activation.',$last['metrics']);
        } finally {
            $lock->release();
        }
    }
}
