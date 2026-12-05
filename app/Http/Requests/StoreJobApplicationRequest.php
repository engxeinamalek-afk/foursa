<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJobApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
    protected function prepareForValidation(): void
    {
        $this->merge([
            'job_post_id' => $this->route('post')->id,
        ]);
    }
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'job_post_id' => [
                Rule::unique('job_applications', 'job_post_id')
                    ->where('candidate_id', $this->user()->id),
            ]
        ];
    }
    public function messages(): array
    {
        return [
            'job_post_id.unique' => "You have already apply to this job!",
        ];
    }
}
