<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnglishVisit extends Model
{
    protected $table = 'english_visits';
    protected $fillable = [
        'date',
        'child_id',
        'present',
        'teacher_id',
        'visit_type',
        'visit_units',
    ];
    
    protected $casts = [
        'date' => 'datetime',
        'present' => 'boolean',
        'visit_units' => 'integer',
    ];
}
