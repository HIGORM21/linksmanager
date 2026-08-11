<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                $slug = Str::slug($value);
                $query = $this->user()->tags()->where('slug', $slug);

                if ($this->route('tag') !== null) {
                    $query->whereKeyNot($this->route('tag')->id);
                }

                if ($query->exists()) {
                    $fail('Já existe uma tag com esse nome.');
                }
            }],
        ];
    }
}
