<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class EditorStoreArticleRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required',
            'description' => 'required',
            'slug' => 'required',
            'content' => 'nullable',
            'tags' => 'nullable',
            'is_public' => 'nullable|boolean',
            'lang' => 'nullable|string|size:2',
            'section_id' => 'nullable|exists:sections,id',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => text('required_title'),
            'description.required' => text('required_description'),
            'slug.required' => text('required_slug'),
            'is_public.boolean' => text('invalid_boolean'),
            'lang.size' => text('invalid_lang'),
            'section_id.exists' => text('invalid_section'),
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $response = response()->view('components.form-error-message', [
            'errors' => $validator->errors(),
        ])
            ->withHeaders([
                'HX-Reswap' => 'innerHTML show:top',
                'HX-Retarget' => '#editor-form-message',
            ]);

        throw new HttpResponseException($response);
    }
}
