<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id', function ($attribute, $value, $fail) {
                if ($value && $this->user()->folders()->whereKey($value)->doesntExist()) {
                    $fail('A pasta selecionada é inválida.');
                }
            }],
        ];
    }
}
