<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class SettingUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'name.required' => text('required_name'),
            'email.required' => text('required_email'),
            'email.unique' => text('email_taken'),
            'password.required' => text('required_password'),
            'theme.in' => text('invalid_theme'),
            'font_size.in' => text('invalid_font_size'),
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
            'image' => 'nullable',
            'name' => 'required',
            'email' => ['required', Rule::unique('users', 'email')->ignore(auth()->id())],
            'bio' => 'nullable',
            'password' => 'nullable',
            'theme' => ['nullable', Rule::in(['v0', 'v1'])],
            'font_size' => ['nullable', Rule::in(['14px', '16px', '18px'])],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $response = response()->view('components.form-error-message', [
            'errors' => $validator->errors(),
        ])
            ->withHeaders([
                'HX-Reswap' => 'innerHTML show:top',
                'HX-Retarget' => '#settings-form-message',
            ]);

        throw new HttpResponseException($response);
    }
}
