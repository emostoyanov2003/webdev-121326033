<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EnglishPaymentAllocation extends Model
{
    protected $table='english_payment_allocations';
    protected $fillable=['payment_id','monthly_fee_id','amount_cents'];
    protected $casts=['amount_cents'=>'integer'];
    public function fee() { return $this->belongsTo(EnglishMonthlyFee::class,'monthly_fee_id'); }
    public function payment() { return $this->belongsTo(EnglishPayment::class,'payment_id'); }
}
