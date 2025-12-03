<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['code','name','sks','semester','koordinator_id'];

    public function lecturers()
    {
        return $this->belongsToMany(Lecturer::class, 'course_lecturer');
    }
    
    public function koordinator()
    {
        return $this->belongsTo(Lecturer::class, 'koordinator_id');
    }
}
