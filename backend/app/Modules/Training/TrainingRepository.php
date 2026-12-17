<?php

namespace App\Modules\Training;

use App\Jobs\RunTraining;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrainingRepository
{
    public function samples(int $user): Builder
    {
        return DB::table('training_samples')->where('user_id', $user);
    }

    public function runs(int $user): Builder
    {
        return DB::table('training_runs')->where('user_id', $user);
    }

    public function active(int $user): ?string
    {
        return $this->runs($user)->where('active', true)->value('id');
    }

    public function add(int $user, string $source, string $original, string $preferred, ?string $generator = null): void
    {
        $this->samples($user)->insert(['id' => Str::uuid()->toString(), 'user_id' => $user, 'source' => $source, 'original' => $original, 'preferred' => $preferred, 'reference' => $preferred, 'generator' => $generator, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function queue(int $user, string $action): string
    {
        return DB::transaction(function () use ($user, $action) {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            abort_if($this->runs($user)->whereIn('status', ['queued', 'running'])->exists(), 409, 'A job is already in progress.');
            if ($action === 'train') {
                $rows = $this->samples($user)->where('status', 'approved');
                app(PairValidator::class)->check((clone $rows)->get(['source', 'original', 'preferred'])->all());
                abort_if($rows->distinct()->count('split') !== 3, 422, 'Approve independent train, validation and test documents first.');
            }
            $id = Str::uuid()->toString();
            $this->runs($user)->insert(['id' => $id, 'user_id' => $user, 'action' => $action, 'status' => 'queued', 'message' => 'Waiting for the training worker', 'created_at' => now(), 'updated_at' => now()]);
            RunTraining::dispatch($user, $id)->onConnection('training')->onQueue('training');

            return $id;
        });
    }

    public function activate(int $user, ?string $id): void
    {
        DB::transaction(function () use ($user, $id) {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            if ($id) {
                abort_unless($this->runs($user)->where('id', $id)->where('status', 'ready')->exists(), 404);
                abort_unless(is_file(base_path("../training/runs/$id/adapter_model.safetensors")), 409, 'Missing adapter.');
            }
            $this->runs($user)->update(['active' => false]);
            if ($id) {
                $this->runs($user)->where('id',$id)->update(['active' => true]);
            }
        });
    }
}
