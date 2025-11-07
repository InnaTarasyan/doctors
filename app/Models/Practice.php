<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Practice extends Model
{
    use HasFactory;

    protected $fillable = [
        'uid',
        'name',
        'accepts_new_patients',
        'phone',
        'website',
        'street',
        'street2',
        'city',
        'state',
        'zip',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'accepts_new_patients' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function doctors()
    {
        return $this->belongsToMany(Doctor::class)
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}

