<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'student_number' => 'required|string|unique:students,student_number',
            'first_name'     => 'required|string',
            'last_name'      => 'required|string',
            'dob'            => 'nullable|date',
            'address'        => 'nullable|string',
            'status'         => 'in:active,in_active'
        ];
    }

    public function messages($messages = [
        'status' => 422,
        'student_number.required' => 'Student number is required.',
        'student_number.unique'   => ' This student number is already exist.',
        'first_name.required'     => 'First name is required.',
        'last_name.required'      => 'Last name is required.',
        'status.in'               => 'Status must be either active or in_active.',
    ])
    {
        return $messages;
    }
}
