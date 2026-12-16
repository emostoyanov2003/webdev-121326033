<?php
namespace App\Services;

use App\Models\{EnglishUser,EnglishChild,EnglishMonthlyFee,EnglishPayment,EnglishEnrollmentRequest};
use App\Support\AcademicYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** One permission-scoped read layer for the HTML pages, REST API and MCP bridge. */
final class CourseRecordsService
{
    public function __construct(private AccessService $access,private FeeExplanationService $explanations) {}

    public function childrenQuery(EnglishUser $actor,string $year):Builder
    {return EnglishChild::visibleTo($actor)->forAcademicYear($year)->orderBy('surname')->orderBy('name')->orderBy('last_name');}

    public function child(EnglishUser $actor,int $id,string $year):EnglishChild
    {return $this->access->child($actor,$id,$year);}

    public function children(EnglishUser $actor,string $year):Collection
    {
        return $this->childrenQuery($actor,$year)->get(['id','name','surname','last_name','kindergarten','group','academic_year','status','money_to_pay','discount'])
            ->map(fn($c)=>['id'=>$c->id,'name'=>trim($c->name.' '.$c->surname.' '.$c->last_name),'kindergarten'=>$c->kindergarten,'group'=>$c->group,'academic_year'=>$c->academic_year,'status'=>$c->status,'money_to_pay'=>$c->money_to_pay,'discount'=>$c->discount]);
    }

    public function visits(EnglishUser $actor,int $childId,string $year):Collection
    {
        return $this->child($actor,$childId,$year)->visits()->where('present',true)->orderByDesc('date')->get()
            ->map(fn($v)=>['id'=>$v->id,'date'=>$v->date->format('Y-m-d'),'type'=>$v->visit_type,'units'=>$v->visit_units]);
    }

    public function monthlyFees(EnglishUser $actor,int $childId,string $year):Collection
    {return $this->child($actor,$childId,$year)->monthlyFees()->orderByDesc('period')->get();}

    public function feeData(EnglishUser $actor,int $childId,string $year):Collection
    {return $this->monthlyFees($actor,$childId,$year)->map(fn($fee)=>['id'=>$fee->id]+$fee->explanationFacts());}

    public function explain(EnglishUser $actor,int $id,string $year):array
    {
        $this->access->requireRole($actor,'user');
        $fee=EnglishMonthlyFee::whereHas('child',fn($q)=>$q->visibleTo($actor)->forAcademicYear($year))->findOrFail($id);
        return $this->explanations->explain($fee);
    }

    public function paymentQuery(EnglishUser $actor,string $year):Builder
    {
        return EnglishPayment::whereIn('child_id',$this->childrenQuery($actor,$year)->reorder()->select('id'))->where('status','paid')->with(['child','allocations.fee'])->latest()->orderByDesc('id');
    }

    public function payments(EnglishUser $actor,string $year):Collection
    {
        return $this->paymentQuery($actor,$year)->get()->map(fn($p)=>[
            'id'=>$p->id,'child_id'=>$p->child_id,'amount_cents'=>$p->amount,'currency'=>$p->currency,'method'=>$p->payment_method,'date'=>$p->created_at->toDateTimeString(),
            'allocations'=>$p->allocations->map(fn($a)=>['period'=>$a->fee->period->format('Y-m'),'amount_cents'=>$a->amount_cents]),
        ]);
    }

    public function applications(EnglishUser $actor,string $year):Collection
    {
        $this->access->requireRole($actor,'user');
        return EnglishEnrollmentRequest::where('user_id',$actor->id)->where('academic_year',$year)->latest()->get()
            ->map(fn($r)=>['id'=>$r->id,'name'=>trim($r->name.' '.$r->surname.' '.$r->last_name),'kindergarten'=>$r->requested_kindergarten,'group'=>$r->group,'status'=>$r->status,'created_at'=>$r->created_at->toDateTimeString()]);
    }
}
