<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class Lecturer extends Model
{
    protected $fillable = ['nidn','name','type','max_sks','max_courses_per_day'];

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_lecturer');
    }
}
