<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreLogoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attachment' => ['required',
                File::types(['jpg', 'jpeg', 'png', 'gif'])->max(2048),
                'extensions:jpg,jpeg,png,gif',
                Rule::dimensions()->maxWidth(4000)->maxHeight(4000)
                                ->minWidth(100)->minHeight(100),
            ],
        ];
    }
}
