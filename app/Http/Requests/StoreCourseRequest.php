<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest {
    public function authorize() { return true; }

    public function rules() {
        return [
            'code' => 'required|string|unique:courses,code',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'credits' => 'required|integer|min:1|max:10',
            'status' => 'in:enrolled,completed,dropped'
        ];
    }

    public function messages() {
        return [
            'status.in' => 'Invalid status. Allowed values are: enrolled, completed, dropped.',
            'code.required' => 'Course code is required.',
            'code.unique'   => 'This course code already exists.',
            'title.required'=> 'Course title is required.',
            'credits.required' => 'Credits are required.',
            'credits.integer'  => 'Credits must be a number.'
        ];
    }
}
