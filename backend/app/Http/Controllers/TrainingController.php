<?php

namespace App\Http\Controllers;

use App\Modules\Training\PairValidator;
use App\Modules\Training\TrainingRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrainingController extends Controller
{
    public function __construct(private TrainingRepository $repo) {}

    public function index(Request $r): array
    {
        $user = $r->user()->id;

        return ['samples' => $this->repo->samples($user)->latest()->get(), 'runs' => $this->repo->runs($user)->latest()->limit(20)->get(), 'active' => $this->repo->active($user)];
    }

    public function start(Request $r): array
    {
        $action = $r->validate(['action' => 'required|in:collect,train'])['action'];

        return ['id' => $this->repo->queue($r->user()->id, $action)];
    }

    public function add(Request $r): array
    {
        if ($r->hasFile('file')) {
            $r->validate(['file' => 'file|max:512|extensions:csv,jsonl']);
            $file = $r->file('file');
            $stream = fopen($file->getRealPath(), 'r');
            $rows = [];
            if (strtolower($file->getClientOriginalExtension()) === 'csv') {
                $headers = fgetcsv($stream, escape: '');
                abort_unless($headers, 422, 'Missing header');
                while (($row = fgetcsv($stream, escape: '')) !== false) {
                    abort_if(count($headers) !== count($row) || count($rows) >= 50, 422, 'Invalid CSV or more than 50 rows.');
                    $rows[] = array_combine($headers, $row);
                }
            } else {
                while (($line = fgets($stream)) !== false) {
                    abort_if(count($rows) >= 50, 422, 'Import up to 50 pairs at once.');
                    $rows[] = json_decode($line, true);
                }
            }
            fclose($stream);
            $r->merge(['rows' => $rows]);
        }
        $data = $r->validate(['rows' => 'required|array|min:1|max:50', 'rows.*.source' => 'required|string|max:250', 'rows.*.original' => 'required|string|max:3000', 'rows.*.preferred' => 'required|string|max:3000', 'permission' => 'accepted']);
        DB::transaction(function () use ($r, $data) {
            foreach ($data['rows'] as $pair) {
                $this->repo->add($r->user()->id, $pair['source'], $pair['original'], $pair['preferred']);
            }
        });

        return ['count' => count($data['rows'])];
    }

    public function review(Request $r, string $id): array
    {
        $query = $this->repo->samples($r->user()->id)->where('id', $id);
        $pair = $query->first();
        abort_unless($pair, 404);
        if ($r->input('status') === 'rejected') {
            $query->update(['status' => 'rejected', 'split' => null, 'approved_at' => null, 'updated_at' => now()]);

            return ['status' => 'rejected'];
        }
        $data = $r->validate(['status' => 'required|in:approved', 'preferred' => 'required|string|max:3000', 'split' => 'required|in:train,validation,test', 'permission' => 'accepted']);
        $pair->preferred = $data['preferred'];
        app(PairValidator::class)->check([$pair]);
        $query->update(['status' => 'approved', 'preferred' => $data['preferred'], 'split' => $data['split'], 'approved_at' => now(), 'updated_at' => now()]);

        return ['status' => 'approved'];
    }

    public function activate(Request $r): array
    {
        $data = $r->validate(['id' => 'present|nullable|uuid']);
        $this->repo->activate($r->user()->id, $data['id']);

        return ['active' => $data['id']];
    }
}
