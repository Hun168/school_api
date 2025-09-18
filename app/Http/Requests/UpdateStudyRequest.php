<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudyRequest extends FormRequest {
    public function authorize() { return true; }

    public function rules() {
        return [
            'id'         => 'required|integer|exists:studies,id',
            'student_id' => 'required|exists:students,id',
            'course_id'  => 'required|exists:courses,id',
            'grade'      => 'sometimes|string', // Optional grade field
            'enrolled_at'=> 'sometimes|date',   // Optional enrolled_at field
        ];
    }

    public function messages() {
        return [
            'id.required'         => 'Study ID is required.',
            'id.integer'          => 'Study ID must be an integer.',
            'id.exists'           => 'Invalid Study ID.',
            'student_id.required' => 'Student ID is required.',
            'student_id.exists'   => 'Invalid student ID.',
            'course_id.required'  => 'Course ID is required.',
            'course_id.exists'    => 'Invalid course ID.',
            'grade.string'        => 'Grade must be a string.',
            'enrolled_at.date'    => 'Enrolled at must be a valid date.'
        ];
    }
}
