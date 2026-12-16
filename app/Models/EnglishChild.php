<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EnglishChild extends Model
{
    protected $table = 'english_children';
    protected $fillable = [
        'name','surname','last_name','kindergarten','group','academic_year',
        'kindergarten_id','kindergarten_group_id','parent_name','parent_surname','parent_last_name',
        'phone','email','money_to_pay','discount','status','user_id',
    ];
    protected $casts = ['money_to_pay'=>'decimal:2','discount'=>'integer','status'=>'integer'];

    protected static function booted(): void
    {
        static::saving(function (EnglishChild $child) {
            if (!$child->exists || $child->isDirty(['kindergarten','group'])) {
                $kg = EnglishKindergartens::where('name', $child->kindergarten)->first();
                $group = $kg?->groups()->where('name', $child->group)->first();
                if (!$group) throw ValidationException::withMessages(['group'=>'Групата не принадлежи към избраната детска градина.']);
                $child->kindergarten_id = $kg->id;
                $child->kindergarten_group_id = $group->id;
            }
        });
    }

    public function scopeForAcademicYear(Builder $query, string $year): Builder
    { return $query->where($this->getTable().'.academic_year', $year); }

    public function scopeVisibleTo(Builder $query, EnglishUser $user): Builder
    {
        return match ($user->role) {
            'admin' => $query,
            'teacher' => $query->whereIn('english_children.kindergarten_id', $user->kindergartens()->select('english_kindergartens.id')),
            'user' => $query->where('english_children.user_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function user() { return $this->belongsTo(EnglishUser::class); }
    public function kindergartenRecord() { return $this->belongsTo(EnglishKindergartens::class, 'kindergarten_id'); }
    public function groupRecord() { return $this->belongsTo(EnglishKindergartenGroup::class, 'kindergarten_group_id'); }
    public function visits() { return $this->hasMany(EnglishVisit::class, 'child_id'); }
    public function monthlyFees() { return $this->hasMany(EnglishMonthlyFee::class, 'child_id'); }
    public function payments() { return $this->hasMany(EnglishPayment::class, 'child_id'); }
    public function paymentOrders() { return $this->hasMany(EnglishPaymentOrder::class, 'child_id'); }
}
