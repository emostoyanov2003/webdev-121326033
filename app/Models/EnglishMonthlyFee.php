<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnglishMonthlyFee extends Model
{
    protected $table='english_monthly_fees';
    protected $fillable=['child_id','period','standard_count','double_count','total_units','unit_price_cents','discount_percent','amount_cents','paid_cents','notified_at','reminded_at'];
    protected $casts=[
        'period'=>'date','standard_count'=>'integer','double_count'=>'integer','total_units'=>'integer',
        'unit_price_cents'=>'integer','discount_percent'=>'integer','amount_cents'=>'integer','paid_cents'=>'integer',
        'notified_at'=>'datetime','reminded_at'=>'datetime',
    ];

    public function child() { return $this->belongsTo(EnglishChild::class,'child_id'); }
    public function allocations() { return $this->hasMany(EnglishPaymentAllocation::class,'monthly_fee_id'); }
    public function dueCents(): int { return max(0,$this->amount_cents-$this->paid_cents); }

    /** This whitelist is the only business data allowed to leave for AI inference. */
    public function explanationFacts(): array
    {
        return [
            'period'=>$this->period->format('Y-m'),
            'standard_count'=>$this->standard_count,
            'double_count'=>$this->double_count,
            'total_units'=>$this->total_units,
            'unit_price_cents'=>$this->unit_price_cents,
            'discount_percent'=>$this->discount_percent,
            'amount_cents'=>$this->amount_cents,
            'paid_cents'=>$this->paid_cents,
            'due_cents'=>$this->dueCents(),
            'currency'=>'EUR',
        ];
    }
}
