<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EnglishKindergartens extends Model
{
    protected $table='english_kindergartens';
    protected $fillable=['name'];

    public function teachers()
    {
        return $this->belongsToMany(EnglishUser::class,'english_kindergarten_teacher','kindergarten_id','teacher_id')->withTimestamps();
    }
    public function groups()
    {
        return $this->hasMany(EnglishKindergartenGroup::class,'kindergarten_id')->orderBy('sort_order')->orderBy('id');
    }
    public function children() { return $this->hasMany(EnglishChild::class, 'kindergarten_id'); }
    public function groupTax(?string $groupName): ?float
    {
        $group=$this->relationLoaded('groups') ? $this->groups->firstWhere('name',$groupName) : $this->groups()->where('name',$groupName)->first();
        return $group ? (float)$group->tax : null;
    }
    public function scopeForTeacher(Builder $query,int $teacherId): Builder
    {
        return $query->whereHas('teachers',fn (Builder $q)=>$q->where('english_users.id',$teacherId));
    }
}
