<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'uid',
        'npi',
        'first_name',
        'last_name',
        'middle_name',
        'title',
        'gender',
        'slug',
        'image_url',
        'bio',
        'languages',
        'licensures',
    ];

    protected $casts = [
        'languages' => 'array',
        'licensures' => 'array',
    ];

    public function specialties()
    {
        return $this->belongsToMany(Specialty::class)->withTimestamps();
    }

    public function practices()
    {
        return $this->belongsToMany(Practice::class)
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}

