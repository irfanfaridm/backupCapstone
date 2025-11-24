<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class StudentClass extends Model
{
    protected $table = 'classes';
    
    protected $fillable = ['name', 'level', 'description'];

    /**
     * Get the semester range for this class level
     */
    public function getSemesterRangeAttribute()
    {
        switch ($this->level) {
            case 1:
                return 'Semester 1-2';
            case 2:
                return 'Semester 3-4';
            case 3:
                return 'Semester 5-6';
            case 4:
                return 'Semester 7-8';
            default:
                return 'Unknown';
        }
    }

    /**
     * Get the level name
     */
    public function getLevelNameAttribute()
    {
        return "Tingkat {$this->level}";
    }
}
