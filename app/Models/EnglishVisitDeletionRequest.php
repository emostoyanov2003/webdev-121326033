<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnglishVisitDeletionRequest extends Model
{
    protected $table = 'english_visit_deletion_requests';

    protected $fillable = [
        'visit_id',
        'pending_key',
        'child_id',
        'child_name',
        'child_surname',
        'child_last_name',
        'kindergarten',
        'group',
        'visit_date',
        'visit_type',
        'visit_units',
        'teacher_id',
        'academic_year',
        'reason',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'visit_units' => 'integer',
        'reviewed_at' => 'datetime',
    ];
}
