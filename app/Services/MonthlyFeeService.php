<?php
namespace App\Services;

use App\Models\{EnglishChild,EnglishMonthlyFee};
use App\Notifications\EnglishChildTaxCalculated;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB,Log};
use Illuminate\Validation\ValidationException;
use Throwable;

final class MonthlyFeeService
{
    public static function previousPeriod(): string
    { return CarbonImmutable::now('Europe/Sofia')->subMonthNoOverflow()->startOfMonth()->toDateString(); }

    public static function period(string $value): string
    {
        if (!preg_match('/^\d{4}-\d{2}(?:-01)?$/D',$value) || (int)substr($value,5,2)<1 || (int)substr($value,5,2)>12)
            throw ValidationException::withMessages(['period'=>'Изберете валиден месец (YYYY-MM).']);
        $period=substr($value,0,7).'-01';
        if ($period >= CarbonImmutable::now('Europe/Sofia')->startOfMonth()->toDateString())
            throw ValidationException::withMessages(['period'=>'Може да се начислява само за приключил месец.']);
        return $period;
    }

    /** 1 standard = 1 unit; 1 double = 2. Round half-up in integer cents. */
    public static function calculate(int $standard,int $double,int $priceCents,int $discount): array
    {
        if (min($standard,$double,$priceCents,$discount)<0 || $discount>100) throw new \InvalidArgumentException('Невалидни параметри на таксата.');
        $units=$standard+2*$double;
        return ['total_units'=>$units,'amount_cents'=>intdiv($units*$priceCents*(100-$discount)+50,100)];
    }

    public function chargeChild(int $childId,string $period): ?EnglishMonthlyFee
    {
        $period=self::period($period);
        $end=CarbonImmutable::parse($period)->endOfMonth()->toDateString();
        return DB::transaction(function () use ($childId,$period,$end) {
            $child=EnglishChild::whereKey($childId)->lockForUpdate()->firstOrFail();
            $existing=$child->monthlyFees()->whereDate('period',$period)->first();
            if ($existing) return $existing;
            $counts=$child->visits()->where('present',true)->whereBetween('date',[$period,$end])
                ->selectRaw('visit_type, COUNT(*) as visit_count')->groupBy('visit_type')->pluck('visit_count','visit_type');
            $standard=(int)($counts['standard']??0); $double=(int)($counts['double']??0);
            if ($standard+$double===0) return null;
            $price=Money::cents($child->groupRecord()->firstOrFail()->tax);
            $discount=(int)$child->discount;
            $calculated=self::calculate($standard,$double,$price,$discount);
            $fee=$child->monthlyFees()->create([
                'period'=>$period,'standard_count'=>$standard,'double_count'=>$double,
                'unit_price_cents'=>$price,'discount_percent'=>$discount,'paid_cents'=>0,
                ...$calculated,
            ]);
            $this->syncBalance($child);
            return $fee;
        },3);
    }

    public function generate(string $period,bool $notify=true): array
    {
        $period=self::period($period);
        $end=CarbonImmutable::parse($period)->endOfMonth()->toDateString();
        $stats=['created'=>0,'existing'=>0,'errors'=>0,'notified'=>0];
        EnglishChild::whereHas('visits',fn($q)=>$q->where('present',true)->whereBetween('date',[$period,$end]))
            ->select('id')->chunkById(100,function ($children) use ($period,$notify,&$stats) {
                foreach($children as $child) {
                    try {
                        $fee=$this->chargeChild((int)$child->id,$period);
                        if (!$fee) continue;
                        $stats[$fee->wasRecentlyCreated?'created':'existing']++;
                        if ($notify && $this->notify($fee)) $stats['notified']++;
                    } catch(Throwable $e) {
                        $stats['errors']++;
                        Log::error('Monthly fee processing failed.',['child_id'=>$child->id,'period'=>$period,'type'=>get_class($e)]);
                    }
                }
            });
        return $stats;
    }

    public function notify(EnglishMonthlyFee $fee): bool
    {
        if ($fee->notified_at) return false;
        try {
            $fee->child->user->notify(new EnglishChildTaxCalculated($fee));
            $fee->update(['notified_at'=>now()]);
            return true;
        } catch(Throwable $e) {
            Log::warning('Monthly fee mail was not delivered.',['fee_id'=>$fee->id,'type'=>get_class($e)]);
            return false;
        }
    }

    public function balanceCents(EnglishChild $child): int
    {
        return (int)$child->monthlyFees()->selectRaw('COALESCE(SUM(amount_cents - paid_cents),0) as balance')->value('balance');
    }

    /** Caller holds the child's database row lock. */
    public function syncBalance(EnglishChild $child): void
    {
        $child->update(['money_to_pay'=>Money::decimal($this->balanceCents($child))]);
    }

    public function assertVisitOpen(int $childId,string $date): void
    {
        if (EnglishMonthlyFee::where('child_id',$childId)->whereDate('period',substr($date,0,7).'-01')->exists())
            throw ValidationException::withMessages(['date'=>'За този месец вече има начислена такса. Отчетът е заключен, за да се запазят финансовите данни.']);
    }
}
