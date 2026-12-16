<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnglishEnrollmentRequest extends Model
{
    protected $table = 'english_enrollment_requests';

    protected $fillable = [
        'name',
        'surname',
        'last_name',
        'requested_kindergarten',
        'group',
        'academic_year',
        'parent_name',
        'parent_surname',
        'parent_last_name',
        'phone',
        'email',
        'user_id',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'rejection_reason',
        'child_id',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];
}
