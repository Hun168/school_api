<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateCourseRequest extends FormRequest {
    public function authorize() { return true; }

    public function rules() {
        return [
            'id' => 'required|integer|exists:courses,id',
            'code' => 'required|string',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'credits' => 'required|integer|min:1|max:10',
            'status' => 'in:active,in_active'
        ];
    }

    public function messages() {
        return [
            'id.required' => 'The ID is required.',
            'id.integer'  => 'The ID must be an integer.',
            'id.exists'   => 'The selected ID is invalid.',
            'code.required' => 'Course code is required.',
            'title.required'=> 'Course title is required.',
            'credits.required' => 'Credits are required.',
        ];
    }
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'status_code' => 422, // ✅ add status code
                'message' => 'Validation Failed or Student Number is invalid',
                'errors' => $validator->errors()
            ], 422) // ✅ also set HTTP response code
        );
    }
}
