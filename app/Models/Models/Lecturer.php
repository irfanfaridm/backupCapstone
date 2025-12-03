<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class Lecturer extends Model
{
    protected $fillable = ['kode_dosen','name','type','max_sks','max_courses_per_day'];

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_lecturer');
    }

    public function getTypeLabelAttribute(): string
    {
        $map = [
            'struktural' => 'Struktural',
            'biasa' => 'Tetap',
            'tidak_tetap' => 'Luar Biasa',
        ];

        return $map[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type));
    }
}
