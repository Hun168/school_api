<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class studyModel extends Model
{
    protected $table = 'studies';
    protected $fillable = ['student_id', 'course_id','grade', 'status'];

    protected $appends = ['student_status', 'course_status'];

    public function student()
    {
        return $this->belongsTo(studentModel::class, 'student_id');
    }

    public function course()
    {
        return $this->belongsTo(courseModel::class, 'course_id');
    }

    // Active/inactive status for student
    public function getStudentStatusAttribute()
    {
        if (!$this->student) return ['active'=>0, 'inactive'=>0];

        return [
            'active' => $this->student->status === 'active' ? 1 : 0,
            'inactive' => $this->student->status !== 'active' ? 1 : 0,
        ];
    }

    // Active/inactive status for course
    public function getCourseStatusAttribute()
    {
        if (!$this->course) return ['active'=>0, 'inactive'=>0];

        return [
            'active' => $this->course->status === 'active' ? 1 : 0,
            'inactive' => $this->course->status !== 'active' ? 1 : 0,
        ];
    }
}
