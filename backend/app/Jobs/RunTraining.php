<?php

namespace App\Jobs;

use App\Modules\AI\LocalModel;
use App\Modules\Training\ArticleSource;
use App\Modules\Training\TrainingRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

class RunTraining implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $user, public string $id) {}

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
        if ($run->action === 'collect') {
            $count = 0;
            $used = $repo->samples($this->user)->pluck('source')->all();
            foreach (ArticleSource::PAGES as $slug) {
                $url = $articles->url($slug);
                if (in_array($url, $used, true)) {
                    continue;
                }
                $this->status('running', "Reading NOAA • $slug • $count of 4 pairs");
                try {
                    $article = $articles->read($slug);
                } catch (ConnectionException) {
                    continue;
                }
                if (! $article) {
                    continue;
                }
                $this->status('running', "Writing AI draft • $slug • $count of 4 pairs");
                $draft = $model->refine($article, 'Paraphrase this article in a formal explanatory style. Preserve meaning, numbers and references.');
                if (Str::squish($article) === Str::squish($draft->text)) {
                    continue;
                }
                $repo->add($this->user, $url, $draft->text, $article, $draft->model);
                if (++$count >= 4) {
                    break;
                }
            }
            $this->status($count ? 'review' : 'failed', $count ? "Review $count new pairs. Approve only accurate rewrites." : 'No new pairs. Check the network or add samples manually.');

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
        $lock = Cache::lock('writing-local-model', 1800);
        if (! $lock->get()) {
            $this->status('failed', 'Local AI busy. Start again after the current request.');

            return;
        }
        try {
            $buffer = '';
            $result = Process::path(base_path('../training'))->timeout(1700)->run(['.venv/bin/python', 'local.py', 'train', $this->id], function ($type, $chunk) use (&$buffer) {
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
