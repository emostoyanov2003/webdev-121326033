<?php

namespace Tests\Feature;

use App\Models\EnglishMonthlyFee;
use App\Services\FeeExplanationService;
use Illuminate\Support\Facades\{Artisan,Cache,Http,Log};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** AC-7: No real outbound calls or database records are used by these tests. */
class AiDiagnosticsTest extends TestCase
{
    private const KEY='fixture_not_a_real_openai_key';
    private const FACTS=[
        'period'=>'2026-01','standard_count'=>4,'double_count'=>1,'total_units'=>6,
        'unit_price_cents'=>450,'discount_percent'=>10,'amount_cents'=>2430,
        'paid_cents'=>1000,'due_cents'=>1430,'currency'=>'EUR',
    ];
    private const PLAN=[
        'layout'=>'balance_first',
        'period'=>'Накратко: {{period}}.',
        'attendance'=>'Според отчета {{attendance}}.',
        'tariff'=>'{{tariff}}.',
        'discount'=>'{{discount}}.',
        'charge'=>'Според разбивката {{charge}}.',
        'paid'=>'До момента {{paid}}.',
        'due'=>'Към момента {{due}}.',
    ];

    protected function setUp():void
    {
        parent::setUp();
        config(['services.ai.enabled'=>true,'services.ai.api_key'=>self::KEY,'services.ai.model'=>'gpt-4o-mini']);
        Http::preventStrayRequests();
    }

    private function service():FeeExplanationService
    {return app(FeeExplanationService::class);}

    private function validResponse(array $facts=self::FACTS,array $plan=self::PLAN):array
    {
        return ['choices'=>[['finish_reason'=>'stop','message'=>['content'=>json_encode(['facts'=>$facts,'explanation'=>$plan],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]]]];
    }

    private function fee():EnglishMonthlyFee
    {
        return new EnglishMonthlyFee([
            'period'=>'2026-01-01','standard_count'=>4,'double_count'=>1,'total_units'=>6,
            'unit_price_cents'=>450,'discount_percent'=>10,'amount_cents'=>2430,'paid_cents'=>1000,
        ]);
    }

    public function test_AC_7_configuration_problems_are_diagnosed_without_api_calls():void
    {
        Http::fake();
        config(['services.ai.enabled'=>false]);
        $this->assertSame('disabled',$this->service()->diagnose()['reason']);
        config(['services.ai.enabled'=>true,'services.ai.api_key'=>'  ']);
        $this->assertFalse($this->service()->configuration()['key_set']);
        $this->assertSame('missing_key',$this->service()->diagnose()['reason']);
        config(['services.ai.api_key'=>self::KEY,'services.ai.model'=>'']);
        $this->assertSame('missing_model',$this->service()->diagnose()['reason']);
        $this->assertSame(1,Artisan::call('ai:check',['--config-only'=>true]));
        config(['services.ai.model'=>'gpt-4o-mini']);
        $this->assertSame(0,Artisan::call('ai:check',['--config-only'=>true]));
        $this->assertStringContainsString('API връзката още не е проверена',Artisan::output());
        $this->assertStringNotContainsString(self::KEY,Artisan::output());
        Http::assertNothingSent();
    }

    public function test_AC_7_cli_checks_the_actual_schema_with_synthetic_facts_and_no_cache():void
    {
        Http::fake(['https://api.openai.com/v1/chat/completions'=>fn()=>Http::response($this->validResponse())]);
        $this->assertSame(0,Artisan::call('ai:check'));
        $output=Artisan::output();
        $this->assertStringContainsString('HTTP: 200',$output);
        $this->assertStringContainsString('Диагностика: verified',$output);
        $this->assertStringContainsString('OK: OpenAI върна валиден AI резултат.',$output);
        $this->assertStringContainsString('14,30 €',$output);
        $this->assertStringNotContainsString(self::KEY,$output);
        Http::assertSent(function($request){
            $data=$request->data();$schema=$data['response_format']['json_schema']['schema'];
            return json_decode($data['messages'][1]['content'],true)===self::FACTS
                &&$data['store']===false
                &&$schema['properties']['explanation']['additionalProperties']===false
                &&$schema['properties']['explanation']['required']===array_keys(self::PLAN);
        });
        Http::assertSentCount(1);
        $this->assertSame(0,Artisan::call('ai:check'));
        Http::assertSentCount(2);
    }

    public static function httpFailures():array
    {
        return [
            'wrong key'=>[401,'invalid_api_key','invalid_request_error','invalid_key'],
            'denied'=>[403,'not_allowed','invalid_request_error','access_denied'],
            'model'=>[404,'model_not_found','invalid_request_error','model_unavailable'],
            'model in 400'=>[400,'model_not_found','invalid_request_error','model_unavailable'],
            'no credits'=>[429,'insufficient_quota','insufficient_quota','quota_exhausted'],
            'empty balance'=>[429,'credit_balance_exhausted','insufficient_quota','quota_exhausted'],
            'spend limit'=>[429,'project_spend_limit_exceeded','insufficient_quota','quota_exhausted'],
            'quota type'=>[429,null,'insufficient_quota','quota_exhausted'],
            'throttled'=>[429,'rate_limit_exceeded','rate_limit_error','rate_limited'],
            'payment required'=>[402,null,null,'quota_exhausted'],
            'bad schema'=>[400,'invalid_request','invalid_request_error','invalid_request'],
            'unprocessable'=>[422,null,null,'invalid_request'],
            'provider outage'=>[503,null,null,'provider_unavailable'],
            'other status'=>[418,null,null,'http_error'],
        ];
    }

    #[DataProvider('httpFailures')]
    public function test_AC_7_http_diagnostics_do_not_expose_raw_errors(int $status,?string $code,?string $type,string $reason):void
    {
        Http::fake(['https://api.openai.com/v1/chat/completions'=>Http::response(['error'=>['code'=>$code,'type'=>$type,'message'=>'raw error '.self::KEY]],$status)]);
        Log::shouldReceive('warning')->once()->with('Fee explanation fallback.',['reason'=>$reason,'http_status'=>$status]);
        $result=$this->service()->diagnose();
        $this->assertSame('template',$result['source']);
        $this->assertSame($status,$result['http_status']);
        $this->assertSame($reason,$result['reason']);
        $this->assertStringNotContainsString(self::KEY,json_encode($result,JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('raw error',$result['explanation']);
    }

    public static function connectionFailures():array
    {
        return [
            'CA error'=>['cURL error 60: fake certificate detail','tls_error'],
            'timeout'=>['cURL error 28: fake timeout detail','timeout'],
            'DNS'=>['cURL error 6: fake host detail','dns_error'],
            'unreachable'=>['cURL error 7: fake connection detail','network_error'],
            'generic'=>['fake exception detail','network_error'],
        ];
    }

    #[DataProvider('connectionFailures')]
    public function test_AC_7_connection_categories_are_safe(string $message,string $reason):void
    {
        Http::fake(['https://api.openai.com/v1/chat/completions'=>Http::failedConnection($message)]);
        Log::shouldReceive('warning')->once()->with('Fee explanation fallback.',['reason'=>$reason,'http_status'=>null]);
        $result=$this->service()->diagnose();
        $this->assertSame($reason,$result['reason']);
        $this->assertSame('template',$result['source']);
        $this->assertNull($result['http_status']);
        $this->assertStringNotContainsString($message,$result['explanation']);
    }

    public function test_AC_7_valid_layouts_and_all_fact_and_phrase_constraints():void
    {
        $data=['facts'=>self::FACTS,'explanation'=>self::PLAN];
        $service=$this->service();
        $balance=$service->validateOutput($data,self::FACTS);
        $this->assertIsString($balance);
        $this->assertLessThan(mb_strpos($balance,'отчетени са'),mb_strpos($balance,'остатъкът за плащане'));
        $this->assertStringContainsString('14,30 €',$balance);
        $data['explanation']['layout']='calculation';
        $calculation=$service->validateOutput($data,self::FACTS);
        $this->assertIsString($calculation);
        $this->assertLessThan(mb_strpos($calculation,'остатъкът за плащане'),mb_strpos($calculation,'отчетени са'));
        $this->assertNotSame($balance,$calculation);
        foreach(['amount_cents','due_cents','discount_percent'] as $name){
            $bad=$data;$bad['facts'][$name]++;
            $this->assertNull($service->validateOutput($bad,self::FACTS));
        }
        $bad=$data;$bad['facts']['amount_cents']='2430';$this->assertNull($service->validateOutput($bad,self::FACTS));
        $bad=$data;$bad['explanation']['layout']='unknown';$this->assertNull($service->validateOutput($bad,self::FACTS));
        $bad=$data;unset($bad['explanation']['paid']);$this->assertNull($service->validateOutput($bad,self::FACTS));
        $bad=$data;$bad['explanation']['due']='{{charge}}.';$this->assertNull($service->validateOutput($bad,self::FACTS));
        $bad=$data;$bad['explanation']['extra']='Текст';$this->assertNull($service->validateOutput($bad,self::FACTS));
        $bad=$data;$bad['explanation']['due']='{{due}}. <b>999 €</b>';$this->assertNull($service->validateOutput($bad,self::FACTS));
        $this->assertNull($service->validateOutput(null,self::FACTS));
    }

    public function test_AC_7_invalid_model_responses_receive_specific_reasons():void
    {
        $wrongFacts=self::FACTS;$wrongFacts['due_cents']++;
        $badPlan=self::PLAN;$badPlan['due']='{{due}}. 999 EUR.';
        $badStructure=self::PLAN;unset($badStructure['paid']);
        Http::fake(['https://api.openai.com/v1/chat/completions'=>Http::sequence()
            ->push(['choices'=>[['message'=>['refusal'=>'test']]]])
            ->push(['choices'=>[['finish_reason'=>'length','message'=>['content'=>'{']]]])
            ->push(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>'']]]])
            ->push(['choices'=>[['message'=>['content'=>'not-json']]]])
            ->push($this->validResponse($wrongFacts))
            ->push($this->validResponse(self::FACTS,$badPlan))
            ->push($this->validResponse(self::FACTS,$badStructure))
            ->push($this->validResponse())]);
        foreach(['model_refusal','incomplete_response','empty_response','invalid_json','facts_mismatch','invalid_phrases','invalid_structure'] as $reason){
            $result=$this->service()->diagnose();
            $this->assertSame('template',$result['source']);
            $this->assertSame($reason,$result['reason']);
            $this->assertSame(200,$result['http_status']);
        }
        $this->assertSame('ai',$this->service()->diagnose()['source']);
    }

    public function test_AC_7_valid_result_survives_unavailable_cache():void
    {
        Http::fake(['https://api.openai.com/v1/chat/completions'=>Http::response($this->validResponse())]);
        Cache::shouldReceive('get')->once()->andThrow(new \RuntimeException('fake cache error'));
        Cache::shouldReceive('put')->once()->andThrow(new \RuntimeException('fake cache error'));
        $result=$this->service()->explain($this->fee());
        $this->assertSame('ai',$result['source']);
        $this->assertSame(['source','explanation'],array_keys($result));
        $this->assertStringContainsString('14,30 €',$result['explanation']);
        Http::assertSentCount(1);
    }
}
