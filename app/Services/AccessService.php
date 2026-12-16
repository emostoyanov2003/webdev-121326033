<?php
namespace App\Services;

use App\Models\{EnglishChild,EnglishUser};
use App\Support\AcademicYear;

final class AccessService
{
    public function requireRole(EnglishUser $actor,string ...$roles): void
    {
        abort_unless(in_array($actor->role,$roles,true),403,'Нямате права за това действие.');
    }

    public function child(EnglishUser $actor,int $id,?string $year=null): EnglishChild
    {
        $query=EnglishChild::visibleTo($actor);
        if ($year!==null) $query->forAcademicYear($year);
        return $query->findOrFail($id);
    }

    public function parentOwns(EnglishUser $actor,EnglishChild $child): void
    {
        $this->requireRole($actor,'user');
        abort_unless((int)$child->user_id===(int)$actor->id,404,'Детето не е намерено.');
    }

    public function editChild(EnglishUser $actor,EnglishChild $child): void
    {
        $this->requireRole($actor,'user','admin');
        if ($actor->role==='user') $this->parentOwns($actor,$child);
    }
}
