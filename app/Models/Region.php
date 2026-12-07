<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $fillable = [
        'country_id',
        'name',
        'description',
    ];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function wines()
    {
        return $this->hasMany(Wine::class);
    }
}
