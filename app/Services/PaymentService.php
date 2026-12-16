<?php
namespace App\Services;

use App\Models\{EnglishChild,EnglishUser,EnglishPayment,EnglishPaymentOrder};
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

final class PaymentService
{
    public function __construct(private MonthlyFeeService $fees) {}

    private function settleExpiredDemoOrders(EnglishChild $child): void
    {
        $child->paymentOrders()->where('gateway_mode','demo')->where('status','pending')
            ->where('created_at','<',now()->subMinutes(15))->update(['status'=>'failed','response_code'=>'expired','updated_at'=>now()]);
    }

    /** An unfinished, purely local simulation has no Stripe operation to settle. */
    private function unfinishedLocalDemo(EnglishChild $child)
    {
        return $child->paymentOrders()->where('gateway_mode','demo')->whereIn('status',['pending','review'])
            ->whereNull('stripe_session_id')->whereNull('stripe_payment_intent_id')->whereDoesntHave('payment');
    }

    public function pendingForCheckout(EnglishChild $child,StripeGateway $gateway): ?EnglishPaymentOrder
    {
        $orders=$child->paymentOrders()->whereIn('status',['pending','review']);
        if($gateway->mode()==='test')
            $orders->whereNotIn('id',$this->unfinishedLocalDemo($child)->select('id')->getQuery());
        return $orders->latest('id')->first();
    }

    private function ensureNoPending(EnglishChild $child): void
    {
        $this->settleExpiredDemoOrders($child);
        if($child->paymentOrders()->whereIn('status',['pending','review'])->exists())
            throw ValidationException::withMessages(['payment'=>'Има незавършено онлайн плащане. Проверете неговия резултат преди ново плащане.']);
    }

    public function openOrder(EnglishChild $child,StripeGateway $gateway,?EnglishUser $actor=null): EnglishPaymentOrder
    {
        $gateway->assertReady();
        if ($actor) app(AccessService::class)->parentOwns($actor,$child);
        return DB::transaction(function()use($child,$gateway) {
            $row=EnglishChild::whereKey($child->id)->lockForUpdate()->firstOrFail();
            $this->ensureNoPending($row);
            $amount=$this->fees->balanceCents($row);
            if($amount<=0)throw ValidationException::withMessages(['payment'=>'Няма дължима сума.']);
            if(strlen(Money::decimal($amount))>12)throw ValidationException::withMessages(['payment'=>'Сумата надвишава лимита на платежния интерфейс.']);
            $order=EnglishPaymentOrder::create([
                'child_id'=>$row->id,'user_id'=>$row->user_id,'terminal'=>'STRIPE',
                'nonce'=>strtoupper(bin2hex(random_bytes(16))),'gateway_mode'=>$gateway->mode(),
                'amount'=>$amount,'currency'=>'EUR','status'=>'pending',
            ]);
            $number=$order->id;
            if($number<1||$number>999999)throw ValidationException::withMessages(['payment'=>'Диапазонът на номерата за онлайн поръчки е изчерпан.']);
            $order->update(['gateway_order'=>str_pad((string)$number,6,'0',STR_PAD_LEFT)]);
            return $order;
        },3);
    }

    public function startCheckout(EnglishChild $child,EnglishUser $actor,StripeGateway $gateway): EnglishPaymentOrder
    {
        app(AccessService::class)->parentOwns($actor,$child);
        $gateway->assertReady();
        // If creation had a transient network failure, retry the same idempotent order.
        if($gateway->demoEnabled()||$gateway->mode()==='test') DB::transaction(function()use($child,$gateway){
            $row=EnglishChild::whereKey($child->id)->lockForUpdate()->firstOrFail();
            if($gateway->demoEnabled())$this->settleExpiredDemoOrders($row);
            else {
                // Moving from the local demo to Stripe's sandbox must not leave
                // the parent stuck in an obsolete simulation. Preserve every
                // order/payment record; never retire a Stripe test/live order.
                $this->unfinishedLocalDemo($row)->update(['status'=>'failed','response_code'=>'demo_to_test','updated_at'=>now()]);
            }
        },3);
        $order=$child->paymentOrders()->whereIn('status',['pending','review'])->latest('id')->first();
        if ($order && $order->gateway_mode!==$gateway->mode())
            throw ValidationException::withMessages(['payment'=>'Поръчката е създадена в друга платежна среда.']);
        if (!$order) $order=$this->openOrder($child,$gateway,$actor);
        if ($gateway->demoEnabled()) return $order;
        if ($order->stripe_session_id && $order->stripe_checkout_url) return $order;
        $session=$gateway->checkout($order);
        $decision=$gateway->decision($order,$session);
        if(in_array($decision['status'],['paid','failed'],true))return $this->applyGatewayDecision($order,$decision);
        $url=$gateway->validateCheckout($order,$session);
        $order->update(['stripe_session_id'=>$session['id'],'stripe_checkout_url'=>$url]);
        return $order->fresh();
    }

    public function synchronize(EnglishPaymentOrder $order,StripeGateway $gateway): EnglishPaymentOrder
    {
        if ($order->status==='paid' || !$order->stripe_session_id || $order->gateway_mode==='demo') return $order;
        if($order->gateway_mode!==$gateway->mode())throw new \RuntimeException('Поръчката е от друга платежна среда.');
        return $this->applyGatewayDecision($order,$gateway->decision($order,$gateway->retrieve($order->stripe_session_id)));
    }

    public function handleWebhook(string $payload,string $signature,StripeGateway $gateway): void
    {
        $event=$gateway->event($payload,$signature);
        if (!in_array($event['type']??null,['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.async_payment_failed','checkout.session.expired'],true)) return;
        $session=$event['data']['object']??[];
        $id=$session['metadata']['course_order_id']??null;
        // Ignore events from unrelated applications on the same Stripe account.
        if (!is_string($session['metadata']['order_nonce']??null) || !is_scalar($id) || !ctype_digit((string)$id)) return;
        $order=EnglishPaymentOrder::find($id);
        if (!$order || $order->gateway_mode==='demo') return;
        // Use Stripe's signed session and the order's own immutable amount; never trust a browser flag.
        $decision=$gateway->decision($order,$session);
        if (($event['type']??null)==='checkout.session.async_payment_failed' && $decision['status']!=='paid') $decision['status']='failed';
        $this->applyGatewayDecision($order,$decision);
    }

    public function manual(EnglishChild $child,EnglishUser $admin,string $method): EnglishPayment
    {
        abort_unless($admin->role==='admin'&&in_array($method,['cash','pos'],true),403);
        return DB::transaction(function()use($child,$admin,$method) {
            $row=EnglishChild::whereKey($child->id)->lockForUpdate()->firstOrFail();
            $this->ensureNoPending($row);
            $amount=$this->fees->balanceCents($row);
            if($amount<=0)throw ValidationException::withMessages(['payment'=>'Няма дължима сума.']);
            return $this->record($row,$amount,$method,'MAN-'.Str::uuid(),$admin->id);
        },3);
    }

    public function applyGatewayDecision(EnglishPaymentOrder $attempt,array $decision): EnglishPaymentOrder
    {
        return DB::transaction(function()use($attempt,$decision) {
            $child=EnglishChild::whereKey($attempt->child_id)->lockForUpdate()->firstOrFail();
            $order=EnglishPaymentOrder::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if($order->status==='paid')return $order;
            // Decisions must have been validated by the gateway adapter.
            if(!in_array($decision['status']??null,['paid','failed','review'],true))throw new \LogicException('Unknown payment decision');
            $order->update([
                'status'=>$decision['status'],
                'stripe_session_id'=>$decision['stripe_session_id']??$order->stripe_session_id,
                'stripe_payment_intent_id'=>$decision['stripe_payment_intent_id']??$order->stripe_payment_intent_id,
                'response_code'=>$decision['response_code']??null,'verified_at'=>now(),
            ]);
            if($decision['status']==='paid'){
                $this->record($child,$order->amount,'stripe','STRIPE-'.$order->gateway_mode.'-'.$order->nonce,null,$order);
            }
            return $order->fresh();
        },3);
    }

    public function completeDemo(EnglishPaymentOrder $attempt,EnglishUser $parent,bool $approved,StripeGateway $gateway): EnglishPaymentOrder
    {
        abort_unless($gateway->demoEnabled()&&$attempt->gateway_mode==='demo'&&(int)$attempt->user_id===(int)$parent->id,403);
        return DB::transaction(function()use($attempt,$approved) {
            $child=EnglishChild::whereKey($attempt->child_id)->lockForUpdate()->firstOrFail();
            $order=EnglishPaymentOrder::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if($order->status!=='pending')return $order;
            if($order->created_at->lt(now()->subMinutes(15)))$approved=false;
            return $this->applyGatewayDecision($order,['status'=>$approved?'paid':'failed','response_code'=>$approved?'DEMO_OK':'DEMO_FAIL']);
        },3);
    }

    /** The child is locked. Allocate confirmed money to the oldest unpaid monthly charges. */
    private function record(EnglishChild $child,int $amount,string $method,string $reference,?int $adminId,?EnglishPaymentOrder $order=null): EnglishPayment
    {
        if($amount<=0)throw new \LogicException('Payment must be positive');
        $payment=EnglishPayment::create([
            'child_id'=>$child->id,'user_id'=>$child->user_id,'recorded_by_user_id'=>$adminId,
            'payment_order_id'=>$order?->id,'payment_reference'=>$reference,'amount'=>$amount,'currency'=>'EUR',
            'payment_method'=>$method,'gateway_mode'=>$order?->gateway_mode,'stripe_session_id'=>$order?->stripe_session_id,'status'=>'paid','unallocated_cents'=>0,
        ]);
        $remaining=$amount;
        $unpaid=$child->monthlyFees()->whereColumn('amount_cents','>','paid_cents')->orderBy('period')->lockForUpdate()->get();
        foreach($unpaid as $fee){
            if($remaining<=0)break;
            $applied=min($remaining,$fee->dueCents());
            $payment->allocations()->create(['monthly_fee_id'=>$fee->id,'amount_cents'=>$applied]);
            $fee->update(['paid_cents'=>$fee->paid_cents+$applied]);$remaining-=$applied;
        }
        // A verified exceptional overpayment is not lost or applied to unrelated children.
        // It is retained separately for reconciliation by an administrator.
        if($remaining>0)$payment->update(['unallocated_cents'=>$remaining]);
        $this->fees->syncBalance($child);
        return $payment;
    }
}
