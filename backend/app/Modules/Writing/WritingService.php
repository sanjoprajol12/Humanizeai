<?php

namespace App\Modules\Writing;

use App\Modules\AI\Provider;
use App\Modules\AI\RefinementRequest;
use App\Modules\AI\RefinementResult;

class WritingService
{
    public function __construct(private DocumentRepository $documents, private Provider $provider, private RevisionGuard $guard) {}

    public function normalize(string $text): string
    {
        return preg_replace('/[ \t]+$/m', '', str_replace(["\r\n", "\r"], "\n", $text));
    }

    /** Returns a corrected copy for the reader to compare. Nothing is saved. */
    public function check(string $text, ?string $model = null): RefinementResult
    {
        $this->guard->checkInput($text);

        return $this->provider->refine(new RefinementRequest($text, 'Natural', 'Light', $model));
    }

    public function process(array $input): object
    {
        $id = $input['document_id'] ?? null;
        if ($id) {
            $this->documents->owned($id);
        }
        $mode = $input['mode'];
        $source = $this->normalize($input['text']);
        $this->guard->checkInput($source);
        $result = $this->guard->review($this->provider->refine(
            new RefinementRequest($source, $mode === 'Custom' ? $input['style'] : $mode, $input['intensity'], $input['model'] ?? null)
        ));

        return $this->documents->save([
            'document_id' => $id, 'original' => $input['text'], 'output' => $result->text(), 'mode' => $mode, 'intensity' => $input['intensity'],
            'model' => $result->model, 'tokens' => $result->tokens, 'report' => $result->paragraphs,
        ]);
    }
}
