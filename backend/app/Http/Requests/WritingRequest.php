<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WritingRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = ['text' => 'required|string|max:15000', 'document_id' => 'nullable|uuid'];
        if ($this->is('*/process')) {
            $rules['mode'] = ['required', 'string', Rule::in(config('writing.modes'))];
            $rules['intensity'] = ['required', 'string', Rule::in(array_keys(config('writing.intensities')))];
            $rules['style'] = 'required_if:mode,Custom|nullable|string|max:300';
        }

        return $rules;
    }
}
