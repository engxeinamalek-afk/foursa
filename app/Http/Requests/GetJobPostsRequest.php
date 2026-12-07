<?php

namespace App\Http\Requests;

use App\Enums\JobType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetJobPostsRequest extends FormRequest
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
            'min_salary' => ['sometimes', 'required', 'integer', 'min:1000'],
            'max_salary' => ['sometimes', 'required', 'integer', 'min:1000', 'gte:min_salary'],
            'job_type' => ['sometimes', 'required', Rule::Enum(JobType::class)],
            'city' => ['sometimes', 'required', 'string', 'max:10']
        ];
    }
}
