<?php
namespace App\Services;

use App\Models\EnglishPaymentOrder;
use RuntimeException;
use Stripe\StripeClient;
use Stripe\Webhook;
use Stripe\HttpClient\CurlClient;
use Stripe\ApiRequestor;
use Stripe\Exception\{ApiConnectionException,ApiErrorException};

/** Stripe Checkout is the only online gateway. Card data stays on Stripe's hosted page. */
class StripeGateway
{
    public function __construct(private ?\Stripe\HttpClient\ClientInterface $transport=null) {}
    public function mode(): string { return (string) config('services.stripe.mode'); }

    public function demoEnabled(): bool
    {
        return $this->mode()==='demo' && config('course.demo') && app()->environment(['local','testing']);
    }

    public function assertReady(): void
    {
        if ($this->demoEnabled()) return;
        $mode=$this->mode();$secret=(string)config('services.stripe.secret');$webhook=(string)config('services.stripe.webhook_secret');
        if (!in_array($mode,['test','live'],true)
            || !preg_match('/^(?:sk|rk)_'.$mode.'_[A-Za-z0-9_]+$/D',$secret)
            || !str_starts_with($webhook,'whsec_')) throw new RuntimeException('Stripe не е конфигуриран.');
        if ($mode==='live' && (config('course.demo') || !app()->environment('production') || !str_starts_with(config('app.url'),'https://')))
            throw new RuntimeException('Реални плащания изискват производствен HTTPS и изключена демонстрация.');
    }

    protected function client(): StripeClient
    {
        $http=$this->transport??new CurlClient();
        if($http instanceof CurlClient){$http->setConnectTimeout(5);$http->setTimeout(15);}
        ApiRequestor::setHttpClient($http);
        return new StripeClient((string)config('services.stripe.secret'));
    }

    /** Inspect effective test settings without returning any credential. */
    public function testConfiguration(): array
    {
        $public=(string)config('services.stripe.key');
        $secret=(string)config('services.stripe.secret');
        $webhook=(string)config('services.stripe.webhook_secret');
        return [
            'test_mode'=>$this->mode()==='test',
            'public_set'=>$public!=='',
            'public_test'=>preg_match('/^pk_test_[A-Za-z0-9_]+$/D',$public)===1,
            'secret_test'=>preg_match('/^(?:sk|rk)_test_[A-Za-z0-9_]+$/D',$secret)===1,
            'webhook_set'=>preg_match('/^whsec_[A-Za-z0-9_]+$/D',$webhook)===1,
            'curl'=>extension_loaded('curl'),
            'config_cached'=>app()->configurationIsCached(),
        ];
    }

    /** Read-only, explicit test-sandbox check. Never sends a live API request. */
    public function checkTestConnection(): array
    {
        $settings=$this->testConfiguration();
        if(!$settings['test_mode']||!$settings['secret_test']||!$settings['webhook_set']||
           ($settings['public_set']&&!$settings['public_test'])||!$settings['curl'])
            return ['reason'=>'configuration_invalid','http_status'=>null];
        try {
            $this->assertReady();
            // A restricted key with Checkout Sessions read access can also pass.
            // Do not expose returned sessions, customer data, or create an object.
            $list=$this->client()->checkout->sessions->all(['limit'=>1]);
            if(($list->object??null)!=='list'||!is_array($list->data??null))
                return ['reason'=>'unexpected_response','http_status'=>null];
            foreach($list->data as $session)
                if(($session->livemode??null)!==false)return ['reason'=>'unexpected_mode','http_status'=>null];
            return ['reason'=>'verified','http_status'=>200];
        }catch(ApiConnectionException $e){
            $message=$e->getMessage();
            $reason=preg_match('/SSL|certificate|cURL error\s+(?:35|60|77)\b/i',$message)
                ?'tls_error':'network_error';
            return ['reason'=>$reason,'http_status'=>null];
        }catch(ApiErrorException $e){
            $status=$e->getHttpStatus();
            $reason=match($status){
                401=>'invalid_key',
                403=>'access_denied',
                429=>'rate_limited',
                400,404,422=>'invalid_request',
                default=>'provider_error',
            };
            return ['reason'=>$reason,'http_status'=>$status];
        }catch(\Throwable){
            return ['reason'=>'local_error','http_status'=>null];
        }
    }

    public function checkout(EnglishPaymentOrder $order): array
    {
        $this->assertReady();
        if ($this->demoEnabled() || $order->gateway_mode!==$this->mode()) throw new RuntimeException('Несъвместима платежна среда.');
        $params=[
            'mode'=>'payment','payment_method_types'=>['card'],
            'client_reference_id'=>(string)$order->id,
            'line_items'=>[[
                'quantity'=>1,
                'price_data'=>['currency'=>'eur','unit_amount'=>$order->amount,'product_data'=>['name'=>'Месечни такси за английски език']],
            ]],
            'metadata'=>['course_order_id'=>(string)$order->id,'order_nonce'=>$order->nonce],
            'success_url'=>route('english.payments.result',$order->id).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'=>route('english.payments.result',$order->id),
        ];
        // In the course sandbox show exactly the recorded EUR amount, even if
        // the sandbox's Dashboard has currency localization enabled.
        if($this->mode()==='test')$params['adaptive_pricing']=['enabled'=>false];
        $session=$this->client()->checkout->sessions->create($params,['idempotency_key'=>'english-course-'.$order->nonce]);
        return $session->toArray();
    }

    public function retrieve(string $sessionId): array
    {
        $this->assertReady();
        return $this->client()->checkout->sessions->retrieve($sessionId,[])->toArray();
    }

    public function event(string $payload,string $signature): array
    {
        $this->assertReady();
        if ($this->demoEnabled()) throw new RuntimeException('Webhook е изключен за демонстрационния режим.');
        return Webhook::constructEvent($payload,$signature,(string)config('services.stripe.webhook_secret'))->toArray();
    }

    /** Accept a session only when it is the expected server-created order. */
    public function decision(EnglishPaymentOrder $order,array $session): array
    {
        if ($order->gateway_mode!==$this->mode()
            || !is_string($session['id']??null)
            || !str_starts_with($session['id'],'cs_'.$this->mode().'_')
            || ($order->stripe_session_id!==null && $order->stripe_session_id!==$session['id'])
            || (string)($session['metadata']['course_order_id']??'')!==(string)$order->id
            || ($session['metadata']['order_nonce']??null)!==$order->nonce
            || ($session['mode']??null)!=='payment'
            || ($session['livemode']??null)!==($order->gateway_mode==='live')
            || strtolower((string)($session['currency']??''))!=='eur'
            || ($session['amount_total']??null)!==$order->amount)
            throw new RuntimeException('Stripe сесията не съответства на поръчката.');
        $intent=$session['payment_intent']??null;
        if (($session['payment_status']??null)==='paid' && ($session['status']??null)==='complete') {
            if (!is_string($intent) || !str_starts_with($intent,'pi_')) throw new RuntimeException('Липсва потвърдена платежна операция.');
            $status='paid';
        } elseif (($session['status']??null)==='expired') $status='failed';
        else $status='review';
        return ['status'=>$status,'stripe_session_id'=>$session['id'],
            'stripe_payment_intent_id'=>is_string($intent)?$intent:null,
            'response_code'=>'stripe_'.$status];
    }

    public function validateCheckout(EnglishPaymentOrder $order,array $session): string
    {
        $this->decision($order,$session);
        $url=$session['url']??'';
        if (!is_string($url)||!str_starts_with($url,'https://checkout.stripe.com/'))
            throw new RuntimeException('Липсва валиден Stripe Checkout адрес.');
        return $url;
    }
}
