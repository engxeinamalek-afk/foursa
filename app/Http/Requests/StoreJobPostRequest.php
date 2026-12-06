<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\JobType;

class StoreJobPostRequest extends FormRequest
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
            'salary' => ['required', 'integer', 'min:1000'],
            'location' => ['required', 'string'],
            'job_type' => ['required', 'string', Rule::Enum(JobType::class)],
            'expires_at' => ['required', 'date_format:Y-m-d H:i', 'after:now'],
            'skills'   => ['required', 'array', 'min:1'],
            'skills.*' => ['required', 'integer', 'distinct', 'exists:skills,id'],
   
        ];
    }
    public function messages(): array
    {
        return [
            'expires_at.date_format' => 'The :attribute field must match the format YYYY-MM-DD HH:MM (e.g., 2026-12-31 14:30).',
        ];
    }

}
