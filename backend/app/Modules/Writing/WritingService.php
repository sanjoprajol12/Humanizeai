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

    /** Returns a corrected copy for the reader to compare. Nothing is saved. */
    public function check(string $text, ?string $model = null): string
    {
        $this->guard->checkInput($text);

        return $this->provider->refine($text, 'Writing style: Natural. '.config('writing.intensities.Light'), $model)->text;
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
        $result = $this->provider->refine($source, 'Writing style: '.$style.'. '.config('writing.intensities')[$intensity], $input['model'] ?? null);
        $this->guard->checkOutput($source, $result->text);

        return $this->documents->save(['document_id' => $id, 'original' => $input['text'], 'output' => $result->text, 'mode' => $mode, 'intensity' => $intensity, 'model' => $result->model, 'tokens' => $result->tokens]);
    }
}
