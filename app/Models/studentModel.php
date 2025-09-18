<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class studentModel extends Model {
    protected $table = "students";
    protected $fillable = ['user_id','student_number','first_name','last_name','dob','address','status'];

     public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function studies()
    {
        // Fix: tell Laravel the correct foreign key
        return $this->hasMany(studyModel::class, 'student_id', 'id');
    }
}
