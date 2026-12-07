<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $fillable = [
        'name',
        'code',
    ];

    public function regions()
    {
        return $this->hasMany(Region::class);
    }

    public function brands()
    {
        return $this->hasMany(Brand::class);
    }
}
