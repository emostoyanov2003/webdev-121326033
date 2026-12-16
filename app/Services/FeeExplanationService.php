<?php
namespace App\Services;

use App\Models\EnglishMonthlyFee;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\{Cache,Http,Log};
use JsonException;
use Throwable;

/** Read-only language-model adapter: verified facts are rendered by the server. */
final class FeeExplanationService
{
    private const TEMPLATE='{{period}}: {{attendance}}. {{tariff}}. {{discount}}. {{charge}}. {{paid}}. {{due}}.';

    // Structured Outputs constrains each sentence independently. The model
    // chooses the emphasis/order and combination of neutral phrases, without
    // being allowed to invent amounts, add facts, or choose a fact twice.
    private const LAYOUTS=[
        'calculation'=>['period','attendance','tariff','discount','charge','paid','due'],
        'balance_first'=>['period','due','charge','paid','attendance','tariff','discount'],
    ];
    private const PHRASE_CHOICES=[
        'period'=>['{{period}}.','Ето разбивката: {{period}}.','Накратко: {{period}}.'],
        'attendance'=>['{{attendance}}.','За този период {{attendance}}.','Според отчета {{attendance}}.'],
        'tariff'=>['{{tariff}}.','При изчисляването {{tariff}}.','За отчетените посещения {{tariff}}.'],
        'discount'=>['{{discount}}.','За тази такса {{discount}}.','При формирането на сумата {{discount}}.'],
        'charge'=>['{{charge}}.','Според разбивката {{charge}}.','В резултат {{charge}}.'],
        'paid'=>['{{paid}}.','До момента {{paid}}.','Според отчета {{paid}}.'],
        'due'=>['{{due}}.','Към момента {{due}}.','В обобщение {{due}}.'],
    ];

    private const PROBE_FACTS=[
        'period'=>'2026-01','standard_count'=>4,'double_count'=>1,'total_units'=>6,
        'unit_price_cents'=>450,'discount_percent'=>10,'amount_cents'=>2430,
        'paid_cents'=>1000,'due_cents'=>1430,'currency'=>'EUR',
    ];

    private function phrases(array $f): array
    {
        return [
            '{{period}}'=>'Отчетен период '.Carbon::createFromFormat('!Y-m',$f['period'])->locale('bg')->translatedFormat('F Y'),
            '{{attendance}}'=>'отчетени са '.$f['standard_count'].' стандартни и '.$f['double_count'].' двойни посещения ('.$f['total_units'].' отчетни единици)',
            '{{tariff}}'=>'цената на една отчетна единица е '.Money::format($f['unit_price_cents']),
            '{{discount}}'=>'приложеното индивидуално намаление е '.$f['discount_percent'].'%',
            '{{charge}}'=>'начислената месечна такса е '.Money::format($f['amount_cents']),
            '{{paid}}'=>'по тази такса са платени '.Money::format($f['paid_cents']),
            '{{due}}'=>'остатъкът за плащане по нея е '.Money::format($f['due_cents']),
        ];
    }

    public function fallback(EnglishMonthlyFee $fee): string
    { return $this->render(self::TEMPLATE,$fee->explanationFacts()); }

    private function render(string $template,array $facts): string
    {
        $text=strtr($template,$this->phrases($facts));
        return preg_replace_callback('/(^|[.!?]\s+)(\p{Ll})/u',fn($m)=>$m[1].mb_strtoupper($m[2]),$text);
    }

    /** Report only configuration presence; never return a secret or arbitrary config value. */
    public function configuration(): array
    {
        $key=config('services.ai.api_key');$model=config('services.ai.model');
        return [
            'enabled'=>filter_var(config('services.ai.enabled'),FILTER_VALIDATE_BOOLEAN),
            'key_set'=>is_string($key)&&trim($key)!=='',
            'model_set'=>is_string($model)&&trim($model)!=='',
            'default_model'=>is_string($model)&&trim($model)==='gpt-4o-mini',
            'config_cached'=>app()->configurationIsCached(),
        ];
    }

    private function schema(array $facts): array
    {
        $factProperties=[];
        foreach($facts as $key=>$value)$factProperties[$key]=['type'=>is_int($value)?'integer':'string'];
        $parts=['layout'=>['type'=>'string','enum'=>array_keys(self::LAYOUTS)]];
        foreach(self::PHRASE_CHOICES as $key=>$choices)$parts[$key]=['type'=>'string','enum'=>$choices];
        return [
            'type'=>'object',
            'properties'=>[
                'facts'=>['type'=>'object','properties'=>$factProperties,'required'=>array_keys($factProperties),'additionalProperties'=>false],
                'explanation'=>['type'=>'object','properties'=>$parts,'required'=>array_keys($parts),'additionalProperties'=>false],
            ],
            'required'=>['facts','explanation'],'additionalProperties'=>false,
        ];
    }

    /** Validate independently of the provider's JSON schema, before rendering any text. */
    private function validateDetailed(mixed $output,array $facts): array
    {
        if(!is_array($output)||count($output)!==2||!isset($output['facts'],$output['explanation'])||!is_array($output['facts'])||!is_array($output['explanation']))
            return ['reason'=>'invalid_structure','text'=>null];
        $echo=$output['facts'];ksort($echo);$expected=$facts;ksort($expected);
        if($echo!==$expected)return ['reason'=>'facts_mismatch','text'=>null];

        $plan=$output['explanation'];
        $expectedKeys=['layout',...array_keys(self::PHRASE_CHOICES)];
        $actualKeys=array_keys($plan);sort($actualKeys);sort($expectedKeys);
        if($actualKeys!==$expectedKeys||!is_string($plan['layout'])||!isset(self::LAYOUTS[$plan['layout']]))
            return ['reason'=>'invalid_structure','text'=>null];
        foreach(self::PHRASE_CHOICES as $key=>$choices){
            if(!is_string($plan[$key])||!in_array($plan[$key],$choices,true))
                return ['reason'=>'invalid_phrases','text'=>null];
        }
        $parts=array_map(fn($key)=>$plan[$key],self::LAYOUTS[$plan['layout']]);
        return ['reason'=>'verified','text'=>$this->render(implode(' ',$parts),$facts)];
    }

    public function validateOutput(mixed $output,array $facts): ?string
    {return $this->validateDetailed($output,$facts)['text'];}

    private function failure(string $fallback,string $reason,?int $status=null,bool $log=true): array
    {
        // Never log an exception message, request/response body, model output or key.
        if($log)Log::warning('Fee explanation fallback.',['reason'=>$reason,'http_status'=>$status]);
        return ['source'=>'template','explanation'=>$fallback,'reason'=>$reason,'http_status'=>$status];
    }

    private function httpReason(int $status,mixed $code,mixed $type): string
    {
        if($status===401)return 'invalid_key';
        if($status===403)return 'access_denied';
        if($status===404||$code==='model_not_found')return 'model_unavailable';
        if($status===429){
            if(in_array($code,['insufficient_quota','credit_balance_exhausted','billing_hard_limit_reached','organization_spend_limit_exceeded','project_spend_limit_exceeded','organization_usage_limit_exceeded'],true)||$type==='insufficient_quota')
                return 'quota_exhausted';
            return 'rate_limited';
        }
        if($status===402)return 'quota_exhausted';
        if($status===400||$status===422)return 'invalid_request';
        if($status>=500)return 'provider_unavailable';
        return 'http_error';
    }

    private function connectionReason(ConnectionException $error): string
    {
        // Inspect a cURL code without disclosing the exception message or TLS details.
        for($e=$error;$e!==null;$e=$e->getPrevious()){
            if(preg_match('/cURL error\s+(\d+)\b/i',$e->getMessage(),$m)){
                return match((int)$m[1]){
                    35,51,58,60,77,83,90,91=>'tls_error',
                    28=>'timeout',
                    5,6=>'dns_error',
                    default=>'network_error',
                };
            }
        }
        return 'network_error';
    }

    private function attempt(array $facts,bool $useCache): array
    {
        $fallback=$this->render(self::TEMPLATE,$facts);
        $settings=$this->configuration();
        if(!$settings['enabled'])return $this->failure($fallback,'disabled',null,false);
        if(!$settings['key_set'])return $this->failure($fallback,'missing_key',null,false);
        if(!$settings['model_set'])return $this->failure($fallback,'missing_model',null,false);
        $model=trim((string)config('services.ai.model'));
        $cacheKey='fee-explanation:v2:'.hash('sha256',json_encode($facts).':'.$model);
        if($useCache){
            try {
                if(is_string($cached=Cache::get($cacheKey))&&trim($cached)!=='')
                    return ['source'=>'ai','explanation'=>$cached,'reason'=>'cached','http_status'=>null];
            }catch(Throwable){
                // An unavailable cache must not hide an otherwise valid AI result.
                Log::warning('Fee explanation cache unavailable.',['reason'=>'cache_read_failed']);
            }
        }
        $status=null;
        try {
            $response=Http::withToken(trim((string)config('services.ai.api_key')))->acceptJson()->asJson()->connectTimeout(5)->timeout(13)
                ->withOptions(['allow_redirects'=>false])
                ->post('https://api.openai.com/v1/chat/completions',[
                    'model'=>$model,'store'=>false,'max_completion_tokens'=>700,
                    'messages'=>[
                        ['role'=>'system','content'=>'Състави кратко обяснение на готовата месечна такса на български. Върни facts със същите ключове, типове и стойности. В explanation избери layout: calculation за последователна разбивка или balance_first за извеждане на остатъка на преден план. За всеки от седемте задължителни елемента избери естествена фраза от разрешените в схемата. Не заменяй означенията {{period}}, {{attendance}}, {{tariff}}, {{discount}}, {{charge}}, {{paid}}, {{due}}; сървърът поставя точните факти. Не пресмятай, не създавай нови факти, не добавяй лични данни или HTML. Избери ясни свързващи фрази и подредба според отчетените посещения, намаление, плащане и остатък.'],
                        ['role'=>'user','content'=>json_encode($facts,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)],
                    ],
                    'response_format'=>['type'=>'json_schema','json_schema'=>['name'=>'monthly_fee_explanation_v2','strict'=>true,'schema'=>$this->schema($facts)]],
                ]);
            $status=$response->status();
            if(!$response->successful())
                return $this->failure($fallback,$this->httpReason($status,$response->json('error.code'),$response->json('error.type')),$status);
            $finish=$response->json('choices.0.finish_reason');
            if($response->json('choices.0.message.refusal')||$finish==='content_filter')
                return $this->failure($fallback,'model_refusal',$status);
            if($finish!==null&&$finish!=='stop')return $this->failure($fallback,'incomplete_response',$status);
            $content=$response->json('choices.0.message.content');
            if(!is_string($content)||trim($content)==='')return $this->failure($fallback,'empty_response',$status);
            $validated=$this->validateDetailed(json_decode($content,true,512,JSON_THROW_ON_ERROR),$facts);
            if($validated['text']===null)return $this->failure($fallback,$validated['reason'],$status);

            if($useCache){
                try {Cache::put($cacheKey,$validated['text'],now()->addHours(12));}
                catch(Throwable){Log::warning('Fee explanation cache unavailable.',['reason'=>'cache_write_failed']);}
            }
            return ['source'=>'ai','explanation'=>$validated['text'],'reason'=>'verified','http_status'=>$status];
        }catch(ConnectionException $e){
            return $this->failure($fallback,$this->connectionReason($e));
        }catch(JsonException){
            return $this->failure($fallback,'invalid_json',$status);
        }catch(Throwable){
            return $this->failure($fallback,'internal_error',$status);
        }
    }

    /** Keep provider diagnostics out of the parent-facing and MCP response. */
    public function explain(EnglishMonthlyFee $fee): array
    {
        $result=$this->attempt($fee->explanationFacts(),true);
        return ['source'=>$result['source'],'explanation'=>$result['explanation']];
    }

    /** One explicitly requested provider call on fixed synthetic facts, no DB or cache. */
    public function diagnose(): array
    {return $this->attempt(self::PROBE_FACTS,false);}
}
