<?php

namespace App\Http\Requests;

use App\Modules\AI\LocalModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WritingRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = ['text' => 'required|string|max:15000', 'document_id' => 'nullable|uuid', 'output' => 'nullable|string|max:30000', 'model' => ['nullable', 'string', Rule::in([...LocalModel::available(), LocalModel::PERSONAL])]];
        if ($this->is('*/process')) {
            $rules['mode'] = ['required', 'string', Rule::in(config('writing.modes'))];
            $rules['intensity'] = ['required', 'string', Rule::in(array_keys(config('writing.intensities')))];
            $rules['style'] = 'required_if:mode,Custom|nullable|string|max:300';
        }

        return $rules;
    }
}
