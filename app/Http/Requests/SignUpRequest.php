<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SignUpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Custom messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'email.required' => text('required_email'),
            'username.required' => text('required_username'),
            'email.email' => text('invalid_email'),
            'username.unique' => text('username_taken'),
            'email.unique' => text('email_taken'),
            'password.required' => text('required_password'),
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'username' => 'required|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $response = response()->view('components.form-error-message', [
            'errors' => $validator->errors(),
            'oldEmail' => request()->get('email'),
            'oldUsername' => request()->get('username'),
        ])
            ->withHeaders([
                'HX-Reswap' => 'innerHTML show:top',
                'HX-Retarget' => '#sign-up-form-messages',
            ]);

        throw new HttpResponseException($response);
    }
}
