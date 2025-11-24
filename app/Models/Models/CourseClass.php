<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class CourseClass extends Model
{
    protected $fillable = ['course_id', 'class_id', 'class_code', 'capacity'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function studentClass()
    {
        return $this->belongsTo(StudentClass::class, 'class_id');
    }
}
