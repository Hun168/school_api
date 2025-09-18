<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
class UpdateStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow all authenticated users (can add role-based logic later)
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        // 'first_name','last_name','dob','address','status'
        return [
            'id'            => 'required|integer|exists:students,id',
            'student_number'   => 'required|string|max:100',
            'first_name'  => 'sometimes|string|max:100',
            'last_name'  => 'sometimes|string|max:100',
            'dob'  => 'sometimes|date',
            'address'=> 'sometimes|string|max:255',
            'status' => 'sometimes|in:active,in_active',
        ];
    }

    /**
     * Custom messages for validation errors
     */
    public function messages(): array
    {
        return [
            'id.required' => 'The ID is required.',
            'id.integer'  => 'The ID must be an integer.',
            'id.exists'   => 'The selected ID is invalid.',
            'student_number.string'     => 'The student number must be a string.',
            'student_number.max'        => 'The student number cannot exceed 100 characters.',
            'first_name.string'     => 'The first name must be a string.',
            'first_name.max'        => 'The first name cannot exceed 100 characters.',
            'last_name.string'     => 'The last name must be a string.',
            'last_name.max'        => 'The last name cannot exceed 100 characters.',
            'dob.date'     => 'Please provide a valid date of birth.',
            'address.string'     => 'The address must be a string.',
            'address.max'     => 'The address cannot exceed 255 characters.',
            'status.in'       => 'Status must be either active or in_active.',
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
