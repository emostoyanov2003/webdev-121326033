<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class EnglishPaymentOrder extends Model
{
    protected $table='english_payment_orders';
    protected $fillable=['child_id','user_id','gateway_order','terminal','nonce','gateway_mode','amount','currency','status','rrn','int_ref','response_code','verified_at','stripe_session_id','stripe_checkout_url','stripe_payment_intent_id'];
    protected $casts=['amount'=>'integer','verified_at'=>'datetime'];
    public function child() { return $this->belongsTo(EnglishChild::class,'child_id'); }
    public function payment() { return $this->hasOne(EnglishPayment::class,'payment_order_id'); }
}
