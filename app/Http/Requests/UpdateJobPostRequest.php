<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\JobType;
class UpdateJobPostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $jobPost= $this->route('post');
        return $this->user()->can('update', $jobPost);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'salary' => ['sometimes', 'required', 'integer', 'min:1000'],
            'location' => ['sometimes', 'required', 'string'],
            'job_type' => ['sometimes', 'required', 'string', Rule::Enum(JobType::class)],
            'expires_at' => ['sometimes', 'required', 'date_format:Y-m-d H:i', 'after:now'],
            'skills'   => ['sometimes', 'required', 'array', 'min:1'],
            'skills.*' => ['required', 'integer', 'distinct', 'exists:skills,id'],
   
        ];
    }
}
