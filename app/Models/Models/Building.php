<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    protected $fillable = ['code','name'];

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }
}
