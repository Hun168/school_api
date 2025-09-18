<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudyRequest extends FormRequest
{
    public function authorize() {
        return true;
    }

    public function rules() {
        // Get course_id directly from the request helper
        $courseId = request('course_id');

        return [
            'student_id' => [
                'required',
                'integer',
                Rule::unique('studies')->where(function ($query) use ($courseId) {
                    return $query->where('course_id', $courseId);
                }),
            ],
            'course_id' => 'required|integer',
            'grade' => 'sometimes|string', // Optional grade field
        ];
    }

    public function messages() {
        return [
            'student_id.required' => 'Student is required.',
            'student_id.unique'   => 'This student is already enrolled in this course.',
            'course_id.required'  => 'Course is required.',
        ];
    }
}
