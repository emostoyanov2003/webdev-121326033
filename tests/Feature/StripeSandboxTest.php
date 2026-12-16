<?php

namespace Tests\Feature;

use App\Models\{EnglishChild,EnglishPaymentOrder,EnglishUser};
use App\Services\{PaymentService,StripeGateway};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Artisan,Notification};
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

/** AC-20: real Stripe SDK with a deliberately isolated, non-network transport. */
class StripeSandboxTest extends TestCase
{
    use RefreshDatabase;

    private const KEY='sk_test_course_checkout_fixture';
    private const PUBLIC_KEY='pk_test_course_checkout_fixture';
    private const WEBHOOK='whsec_course_checkout_fixture';
    private ClientInterface $transport;
    private StripeGateway $gateway;

    protected function setUp():void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-26 12:00:00','Europe/Sofia')->utc());
        config([
            'course.demo'=>true,'course.demo_password'=>'DemoPass!2026',
            'services.stripe.mode'=>'demo','services.stripe.secret'=>self::KEY,
            'services.stripe.key'=>self::PUBLIC_KEY,'services.stripe.webhook_secret'=>self::WEBHOOK,
            'services.ai.enabled'=>false,'mail.default'=>'array',
        ]);
        Notification::fake();
        $this->seed();
        $this->transport=new class implements ClientInterface {
            public array $calls=[];
            public array $list=['object'=>'list','data'=>[],'has_more'=>false,'url'=>'/v1/checkout/sessions'];
            public int $listStatus=200;
            public ?array $session=null;
            public function request($method,$absUrl,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){
                $method=strtolower($method);$path=parse_url($absUrl,PHP_URL_PATH);
                $this->calls[]=[$method,$path,$params];
                if($method==='get'&&$path==='/v1/checkout/sessions')
                    return [json_encode($this->list),$this->listStatus,[]];
                if($method==='post'&&$path==='/v1/checkout/sessions'){
                    $this->session=[
                        'object'=>'checkout.session','id'=>'cs_test_course_sandbox_fixture','mode'=>'payment',
                        'livemode'=>false,'payment_status'=>'unpaid','status'=>'open','currency'=>'eur',
                        'amount_total'=>$params['line_items'][0]['price_data']['unit_amount'],
                        'metadata'=>$params['metadata'],'payment_intent'=>null,
                        'url'=>'https://checkout.stripe.com/c/pay/cs_test_course_sandbox_fixture',
                    ];
                    return [json_encode($this->session),200,[]];
                }
                if($method==='get'&&$path==='/v1/checkout/sessions/cs_test_course_sandbox_fixture'&&$this->session)
                    return [json_encode($this->session),200,[]];
                throw new \RuntimeException('Unexpected isolated SDK request.');
            }
        };
        $this->gateway=new StripeGateway($this->transport);
        $this->app->instance(StripeGateway::class,$this->gateway);
    }

    protected function tearDown():void
    {
        \Stripe\ApiRequestor::setHttpClient(new \Stripe\HttpClient\CurlClient());
        parent::tearDown();
    }

    private function parentAccount(string $login='parent'):EnglishUser
    {return EnglishUser::where('email',$login.'@example.test')->firstOrFail();}

    private function child(string $name='Алекс'):EnglishChild
    {return EnglishChild::where('name',$name)->firstOrFail();}

    public function test_AC_20_test_diagnostic_is_read_only_and_refuses_non_test_configuration():void
    {
        $this->assertSame(1,Artisan::call('stripe:check'));
        $this->assertStringContainsString('configuration_invalid',Artisan::output());
        $this->assertSame([],$this->transport->calls);

        config(['services.stripe.mode'=>'test']);
        $this->assertSame(0,Artisan::call('stripe:check',['--config-only'=>true]));
        $this->assertSame([],$this->transport->calls);
        $this->assertSame(0,Artisan::call('stripe:check'));
        $output=Artisan::output();
        $this->assertStringContainsString('HTTP: 200',$output);
        $this->assertStringContainsString('Диагностика: verified',$output);
        foreach([self::KEY,self::PUBLIC_KEY,self::WEBHOOK] as $credential)
            $this->assertStringNotContainsString($credential,$output);
        $this->assertSame([['get','/v1/checkout/sessions',['limit'=>1]]],$this->transport->calls);

        config(['services.stripe.secret'=>'sk_live_fixture_never_used']);
        $this->assertSame(1,Artisan::call('stripe:check'));
        config(['services.stripe.mode'=>'live']);
        $this->assertSame(1,Artisan::call('stripe:check'));
        config(['services.stripe.mode'=>'test','services.stripe.secret'=>self::KEY,'services.stripe.webhook_secret'=>'whsec_']);
        $this->assertSame(1,Artisan::call('stripe:check'));
        config(['services.stripe.webhook_secret'=>self::WEBHOOK,'services.stripe.key'=>'pk_live_fixture_never_used']);
        $this->assertSame(1,Artisan::call('stripe:check'));
        $this->assertCount(1,$this->transport->calls);
    }

    public function test_AC_20_diagnostic_returns_safe_error_categories():void
    {
        config(['services.stripe.mode'=>'test']);
        foreach([401=>'invalid_key',403=>'access_denied',429=>'rate_limited',400=>'invalid_request',503=>'provider_error'] as $status=>$reason){
            $this->transport->listStatus=$status;
            $this->transport->list=['error'=>['type'=>'invalid_request_error','message'=>'fake raw error '.self::KEY]];
            $this->assertSame(1,Artisan::call('stripe:check'));
            $output=Artisan::output();
            $this->assertStringContainsString('HTTP: '.$status,$output);
            $this->assertStringContainsString('Диагностика: '.$reason,$output);
            $this->assertStringNotContainsString(self::KEY,$output);
            $this->assertStringNotContainsString('fake raw error',$output);
        }
        $this->transport->listStatus=200;
        $this->transport->list=['object'=>'list','data'=>[['object'=>'checkout.session','id'=>'cs_live_fake','livemode'=>true]],'has_more'=>false,'url'=>'/v1/checkout/sessions'];
        $this->assertSame('unexpected_mode',$this->gateway->checkTestConnection()['reason']);
    }

    public function test_AC_20_demo_to_real_sandbox_checkout_cancel_resume_webhook_and_receipt():void
    {
        $a=$this->child();$parent=$this->parentAccount();
        $payments=app(PaymentService::class);
        $oldDemo=$payments->openOrder($a,$this->gateway,$parent);
        $other=$this->child('Ники');
        $otherDemo=$payments->openOrder($other,$this->gateway,$this->parentAccount('parent2'));

        config(['services.stripe.mode'=>'test']);
        $this->actingAs($parent,'english');
        $this->get(route('english.payments.checkout',$a->id))->assertOk()
            ->assertSeeText('Тестова среда на Stripe')
            ->assertSeeText('Продължи към Stripe');
        $this->assertSame('pending',$oldDemo->fresh()->status);
        $this->assertSame([],$this->transport->calls);

        $url='https://checkout.stripe.com/c/pay/cs_test_course_sandbox_fixture';
        $this->post(route('english.payments.start',$a->id))->assertRedirect($url);
        $this->assertSame('failed',$oldDemo->fresh()->status);
        $this->assertSame('demo_to_test',$oldDemo->fresh()->response_code);
        $this->assertSame('pending',$otherDemo->fresh()->status);
        $order=$a->paymentOrders()->where('gateway_mode','test')->firstOrFail();
        $this->assertSame('cs_test_course_sandbox_fixture',$order->stripe_session_id);
        $this->assertSame('45.00',$a->fresh()->money_to_pay);
        $this->assertSame(0,$a->payments()->count());

        $params=$this->transport->calls[0][2];
        $this->assertSame('post',$this->transport->calls[0][0]);
        $this->assertSame('payment',$params['mode']);
        $this->assertSame(['card'],$params['payment_method_types']);
        $this->assertSame('eur',$params['line_items'][0]['price_data']['currency']);
        $this->assertSame(4500,$params['line_items'][0]['price_data']['unit_amount']);
        // The SDK serializes boolean form parameters before invoking its transport.
        $this->assertSame(['enabled'=>'false'],$params['adaptive_pricing']);
        $this->assertSame(['course_order_id'=>(string)$order->id,'order_nonce'=>$order->nonce],$params['metadata']);
        $this->assertStringContainsString('/english/payments/orders/'.$order->id.'?session_id={CHECKOUT_SESSION_ID}',$params['success_url']);
        $this->assertStringNotContainsString($a->name,json_encode($params,JSON_UNESCAPED_UNICODE));

        // A return/cancellation is not a paid result. Resume the same session.
        $result=route('english.payments.result',$order->id);
        $this->get($result)->assertOk()->assertSeeText('Тестова среда на Stripe')->assertSeeText('Към текущото плащане');
        $this->assertSame('review',$order->fresh()->status);
        $this->assertSame('45.00',$a->fresh()->money_to_pay);
        $this->assertSame(0,$a->payments()->count());
        $this->post(route('english.payments.start',$a->id))->assertRedirect($url);
        $this->assertSame(1,$a->paymentOrders()->where('gateway_mode','test')->count());
        $this->assertCount(1,array_filter($this->transport->calls,fn($c)=>$c[0]==='post'));

        // The same signed event can arrive more than once; only one payment.
        $this->transport->session['status']='complete';
        $this->transport->session['payment_status']='paid';
        $this->transport->session['payment_intent']='pi_course_sandbox_fixture';
        $payload=json_encode(['id'=>'evt_course_sandbox_fixture','object'=>'event','type'=>'checkout.session.completed','livemode'=>false,'data'=>['object'=>$this->transport->session]],JSON_THROW_ON_ERROR);
        $ts=time();$signature='t='.$ts.',v1='.hash_hmac('sha256',$ts.'.'.$payload,self::WEBHOOK);
        for($i=0;$i<2;$i++)$this->call('POST',route('english.stripe.webhook'),[],[],[],['HTTP_STRIPE_SIGNATURE'=>$signature,'CONTENT_TYPE'=>'application/json'],$payload)->assertOk();
        $this->get($result)->assertOk()->assertSeeText('Успешно плащане')->assertSeeText('Тестова среда на Stripe');
        $this->assertSame('paid',$order->fresh()->status);
        $this->assertSame('0.00',$a->fresh()->money_to_pay);
        $this->assertSame(1,$a->payments()->count());
        $p=$a->payments()->firstOrFail();
        $this->assertSame('test',$p->gateway_mode);
        $this->assertSame(4500,$p->amount);
        $this->get(route('english.payments.receipt',$p->id))->assertOk()->assertHeader('content-type','application/pdf');
    }

    public function test_AC_8_pending_live_order_is_not_retired_or_queried_by_test_mode():void
    {
        $a=$this->child();$parent=$this->parentAccount();
        // A synthetic historical marker, never a live API call.
        $live=EnglishPaymentOrder::create([
            'child_id'=>$a->id,'user_id'=>$parent->id,'gateway_order'=>'990001','terminal'=>'STRIPE',
            'nonce'=>str_repeat('A',32),'gateway_mode'=>'live','amount'=>4500,'currency'=>'EUR','status'=>'pending',
            'stripe_session_id'=>'cs_live_fixture_only','stripe_checkout_url'=>'https://checkout.stripe.com/c/pay/local-fake',
        ]);
        config(['services.stripe.mode'=>'test']);
        $this->actingAs($parent,'english');
        $this->get(route('english.payments.checkout',$a->id))->assertOk()->assertSeeText('Има текуща онлайн поръчка.');
        $this->post(route('english.payments.start',$a->id))->assertSessionHasErrors('payment');
        $this->get(route('english.payments.result',$live->id))->assertOk();
        $this->assertSame('pending',$live->fresh()->status);
        $this->assertSame(0,$a->paymentOrders()->where('gateway_mode','test')->count());
        $this->assertSame('45.00',$a->fresh()->money_to_pay);
        $this->assertSame([],$this->transport->calls);
    }
}
