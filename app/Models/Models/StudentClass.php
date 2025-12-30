<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class StudentClass extends Model
{
    protected $table = 'classes';
    
    protected $fillable = ['prodi', 'angkatan', 'tipe_kelas', 'jumlah_aktif', 'jumlah_cuti'];

    /**
     * Get the total students (jumlah aktif + jumlah cuti)
     */
    public function getTotalMahasiswaAttribute()
    {
        return ($this->jumlah_aktif ?? 0) + ($this->jumlah_cuti ?? 0);
    }

    /**
     * Get the class type name
     */
    public function getTipeKelasNameAttribute()
    {
        $types = [
            'REG' => 'Regular',
            'INT' => 'International',
            'EKSTENSI' => 'Extension'
        ];
        return $types[$this->tipe_kelas] ?? $this->tipe_kelas;
    }

    /**
     * Get the class name (generated from prodi + angkatan + tipe_kelas)
     */
    public function getNameAttribute()
    {
        if (!$this->prodi) {
            return null;
        }
        return "{$this->prodi} - {$this->angkatan} - {$this->tipe_kelas}";
    }

    /**
     * Get level (deprecated - kept for backward compatibility)
     * Returns null as level is no longer stored, derived from angkatan if needed
     */
    public function getLevelAttribute()
    {
        // Level is deprecated in new structure
        // If needed, can be calculated from angkatan and current year
        return null;
    }

    /**
     * Get the course classes for this student class
     */
    public function courseClasses()
    {
        return $this->hasMany(CourseClass::class, 'class_id');
    }
}
