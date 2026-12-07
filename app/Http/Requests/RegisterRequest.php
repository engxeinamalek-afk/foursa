<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\UserRoles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use App\Traits\MapsArabicFields;
use Illuminate\Validation\Rule;
use Override;

class RegisterRequest extends FormRequest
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
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'role'     => ['required', 'string', Rule::enum(UserRole::class)->only([UserRole::Candidate, UserRole::HR, UserRole::Owner])],
        ];
    }

    
    public function messages(){
        return [
            'email.unique' => "Unable to complete registration with the provided details. Please check your information or try logging in"
        ];
    }

}
