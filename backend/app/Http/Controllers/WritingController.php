<?php

namespace App\Http\Controllers;

use App\Http\Requests\WritingRequest;
use App\Http\Resources\RevisionResource;
use App\Modules\Writing\DocumentRepository;
use App\Modules\Writing\WritingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WritingController extends Controller
{
    public function __construct(private DocumentRepository $documents, private WritingService $writing) {}

    public function index(): mixed
    {
        return $this->documents->listing();
    }

    public function history(string $id): mixed
    {
        return RevisionResource::collection($this->documents->history($id));
    }

    public function delete(string $id): Response
    {
        $this->documents->delete($id);

        return response()->noContent();
    }

    public function store(WritingRequest $request): RevisionResource
    {
        return new RevisionResource($this->documents->save(['original' => $request->validated('text'), 'output' => $request->validated('output'), 'document_id' => $request->validated('document_id')]));
    }

    public function process(WritingRequest $request): RevisionResource
    {
        return new RevisionResource($this->writing->process($request->validated()));
    }

    public function check(WritingRequest $request): array
    {
        $result = $this->writing->check($request->validated('text'), $request->validated('model'));

        // The author accepts each change, so rewrites that failed a check are offered too.
        return ['text' => $result->suggestedText(), 'unchecked' => $result->unanswered()];
    }

    public function normalize(WritingRequest $request): array
    {
        return ['text' => $this->writing->normalize($request->validated('text'))];
    }

    public function feedback(Request $request): Response
    {
        $data = $request->validate(['revision_id' => 'required|uuid', 'helpful' => 'required|boolean']);
        $this->documents->rate($data['revision_id'], $data['helpful']);

        return response()->noContent();
    }
}
