<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnglishKindergartenGroup extends Model
{
    protected $table = 'english_kindergarten_groups';

    protected $fillable = [
        'kindergarten_id',
        'name',
        'tax',
        'sort_order',
    ];

    protected $casts = [
        'tax' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function kindergarten()
    {
        return $this->belongsTo(EnglishKindergartens::class, 'kindergarten_id');
    }
}
