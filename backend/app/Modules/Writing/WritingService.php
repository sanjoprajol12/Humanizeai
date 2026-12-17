<?php

namespace App\Modules\Writing;

use App\Modules\AI\Provider;

class WritingService
{
    public function __construct(private DocumentRepository $documents, private Provider $provider, private RevisionGuard $guard) {}

    public function normalize(string $text): string
    {
        return preg_replace('/[ \t]+$/m', '', str_replace(["\r\n", "\r"], "\n", $text));
    }

    public function process(array $input): object
    {
        $id = $input['document_id'] ?? null;
        if ($id) {
            $this->documents->owned($id);
        }
        $mode = $input['mode'];
        $intensity = $input['intensity'];
        $style = $mode === 'Custom' ? $input['style'] : $mode;
        $source = $this->normalize($input['text']);
        $this->guard->checkInput($source);
        $result = $this->provider->refine($source, 'Writing style: '.$style.'. '.config('writing.intensities')[$intensity]);
        $this->guard->checkOutput($source, $result->text);

        return $this->documents->save(['document_id' => $id, 'original' => $input['text'], 'output' => $result->text, 'mode' => $mode, 'intensity' => $intensity, 'model' => $result->model, 'tokens' => $result->tokens]);
    }
}
