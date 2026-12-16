<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class EnglishPayment extends Model
{
    protected $table='english_payments';
    protected $fillable=['child_id','user_id','recorded_by_user_id','payment_order_id','payment_reference','amount','unallocated_cents','currency','payment_method','gateway_mode','status','created_at','stripe_session_id'];
    protected $casts=['amount'=>'integer','unallocated_cents'=>'integer'];
    public function child() { return $this->belongsTo(EnglishChild::class,'child_id'); }
    public function user() { return $this->belongsTo(EnglishUser::class,'user_id'); }
    public function allocations() { return $this->hasMany(EnglishPaymentAllocation::class,'payment_id'); }
    public function order() { return $this->belongsTo(EnglishPaymentOrder::class,'payment_order_id'); }
    public function methodLabel(): string
    {
        return match ($this->payment_method) {
            'cash'=>'В брой', 'pos'=>'Физически ПОС',
            'stripe'=>match($this->gateway_mode) {
                'demo'=>'Stripe (демонстрация)', 'test'=>'Stripe (тест)', default=>'Stripe',
            },
            default=>'Неопределен',
        };
    }
}
