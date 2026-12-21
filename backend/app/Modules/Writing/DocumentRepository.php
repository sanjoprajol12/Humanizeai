<?php

namespace App\Modules\Writing;

use App\Policies\DocumentPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentRepository
{
    public function __construct(private DocumentPolicy $policy) {}

    public function owned(string $id, bool $lock = false): object
    {
        $doc = DB::table('documents')->where('id', $id)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($doc && $this->policy->access(auth()->user(), $doc), 404);

        return $doc;
    }

    public function listing(): mixed
    {
        return DB::table('documents')->where('user_id', auth()->id())->latest('updated_at')->paginate(25, ['id', 'title', 'updated_at']);
    }

    public function history(string $id): mixed
    {
        $this->owned($id);

        return DB::table('document_revisions')->where('document_id', $id)->orderByDesc('version')->paginate(15);
    }

    public function delete(string $id): void
    {
        $this->owned($id);
        DB::table('documents')->where('id', $id)->delete();
    }

    public function save(array $data): object
    {
        return DB::transaction(function () use ($data) {
            $now = now();
            $doc = $data['document_id'] ?? null;
            if ($doc) {
                $this->owned($doc, true);
                DB::table('documents')->where('id', $doc)->update(['updated_at' => $now]);
            } else {
                $doc = (string) Str::uuid();
                DB::table('documents')->insert(['id' => $doc, 'title' => Str::limit(Str::squish($data['original']), 65), 'user_id' => auth()->id(), 'created_at' => $now, 'updated_at' => $now]);
            }
            $version = DB::table('document_revisions')->where('document_id', $doc)->max('version') + 1;
            $row = array_merge($data, ['document_id' => $doc, 'id' => (string) Str::uuid(), 'version' => $version, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('document_revisions')->insert(isset($row['report']) ? ['report' => json_encode($row['report'], JSON_THROW_ON_ERROR)] + $row : $row);

            return (object) $row;
        });
    }

    public function rate(string $id, bool $helpful): void
    {
        $revision = DB::table('document_revisions')->where('id', $id)->whereNotNull('model')->first();
        abort_unless($revision, 404);
        $this->owned($revision->document_id);
        DB::table('ai_feedback')->upsert([['revision_id' => $id, 'helpful' => $helpful, 'created_at' => now(), 'updated_at' => now()]], ['revision_id'], ['helpful', 'updated_at']);
    }
}
