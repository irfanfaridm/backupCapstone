<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingAssignment extends Model
{
    protected $fillable = ['lecturer_id','course_class_id','hours_per_week'];

    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function courseClass()
    {
        return $this->belongsTo(CourseClass::class);
    }
}
