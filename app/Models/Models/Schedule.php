<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = ['teaching_assignment_id','lecturer_id','course_class_id','room_id','timeslot_id','date'];

    public function assignment()
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id');
    }
    
    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class);
    }
    
    public function courseClass()
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function timeslot()
    {
        return $this->belongsTo(Timeslot::class);
    }
}
