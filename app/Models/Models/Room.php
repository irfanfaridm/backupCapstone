<?php

namespace App\Models\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['building_id','code','capacity'];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }
}
