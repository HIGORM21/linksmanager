<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'url', 'max:2048'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'folder_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if ($value && $this->user()->folders()->whereKey($value)->doesntExist()) {
                    $fail('A pasta selecionada é inválida.');
                }
            }],
            'tags' => ['nullable'],
            'is_favorite' => ['boolean'],
            'is_read_later' => ['boolean'],
        ];
    }
}
