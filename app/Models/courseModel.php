<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class courseModel extends Model {
    use HasFactory;
    protected $table = "courses";
    protected $fillable = ['code','title','description','credits','status'];
    public function studies(){ return $this->hasMany(studyModel::class); }
}

