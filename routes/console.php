<?php
use App\Models\EnglishMonthlyFee;
use App\Notifications\EnglishPaymentReminder;
use App\Services\{MonthlyFeeService,FeeExplanationService};
use Illuminate\Support\Facades\{Artisan,Schedule,Log};
use Carbon\CarbonImmutable;

Artisan::command('fees:calculate {--period= : Completed calendar month YYYY-MM} {--no-mail : Generate without email}',function (MonthlyFeeService $fees) {
    $period=$this->option('period')?:MonthlyFeeService::previousPeriod();
    $stats=$fees->generate($period,!$this->option('no-mail'));
    $this->info('Период '.$period.': '.json_encode($stats,JSON_UNESCAPED_UNICODE));
    return $stats['errors'] ? 1 : 0;
})->purpose('Generate the immutable monthly fee records');

Artisan::command('fees:remind',function () {
    $sent=0;
    $month=CarbonImmutable::now('Europe/Sofia')->startOfMonth()->toDateString();
    EnglishMonthlyFee::with('child.user')->whereColumn('amount_cents','>','paid_cents')->whereDate('period','<',$month)
        ->where(fn($q)=>$q->whereNull('reminded_at')->orWhere('reminded_at','<',$month))->chunkById(100,function($fees)use(&$sent){
            foreach($fees as $fee) {
                try {
                    $fee->child->user->notify(new EnglishPaymentReminder($fee));
                    $fee->update(['reminded_at'=>now()]);$sent++;
                } catch(\Throwable $e) { Log::warning('Reminder not delivered.',['fee_id'=>$fee->id,'type'=>get_class($e)]); }
            }
        });
    $this->info("Изпратени напомняния: {$sent}");
})->purpose('Notify parents about unpaid monthly fees');

Schedule::command('fees:calculate')->monthlyOn(1,'17:00')->timezone('Europe/Sofia')->withoutOverlapping();
Schedule::command('fees:remind')->monthlyOn(20,'17:00')->timezone('Europe/Sofia')->withoutOverlapping();

Artisan::command('course:admin {email}',function(){
    $email=mb_strtolower(trim((string)$this->argument('email')));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)){ $this->error('Невалиден имейл.');return 1; }
    if(\App\Models\EnglishUser::where('email',$email)->exists()){ $this->error('Профилът вече съществува.');return 1; }
    $password=$this->secret('Парола за администратора (поне 12 символа)');
    if(!is_string($password)||strlen($password)<12){$this->error('Необходима е по-дълга парола.');return 1;}
    \App\Models\EnglishUser::create(['name'=>'Администратор','surname'=>'—','last_name'=>'—','email'=>$email,'phone'=>'','password'=>$password,'role'=>'admin','terms_accepted_at'=>now()]);
    $this->info('Администраторът е създаден.');return 0;
})->purpose('Create the first administrator without a public default credential');


Artisan::command('ai:check {--config-only : Check settings without making an API request}',function(FeeExplanationService $service){
    $settings=$service->configuration();
    $this->line('AI_ENABLED: '.($settings['enabled']?'true':'false'));
    $this->line('OPENAI_API_KEY: '.($settings['key_set']?'зададен (скрит)':'липсва'));
    $this->line('OPENAI_MODEL: '.(!$settings['model_set']?'липсва':($settings['default_model']?'gpt-4o-mini':'друг зададен модел')));
    $this->line('Кеширана Laravel конфигурация: '.($settings['config_cached']?'да':'не'));
    if($this->option('config-only')){
        if(!$settings['enabled']||!$settings['key_set']||!$settings['model_set']){
            $this->error('Попълнете .env и изпълнете php artisan config:clear.');return 1;
        }
        $this->info('Конфигурацията е налична. API връзката още не е проверена.');return 0;
    }

    $this->line('Проверка с фиктивни отчетни данни (до една API заявка, без четене на базата и без кеш).');
    $result=$service->diagnose();
    if($result['http_status']!==null)$this->line('HTTP: '.$result['http_status']);
    $this->line('Диагностика: '.$result['reason']);
    if($result['source']==='ai'){
        $this->info('OK: OpenAI върна валиден AI резултат.');
        $this->line('Пример с фиктивни данни: '.$result['explanation']);
        return 0;
    }
    $messages=[
        'disabled'=>'AI_ENABLED трябва да бъде true в .env. Изчистете кеша на конфигурацията.',
        'missing_key'=>'Попълнете OPENAI_API_KEY в .env и изчистете кеша на конфигурацията.',
        'missing_model'=>'Задайте OPENAI_MODEL=gpt-4o-mini и изчистете кеша.',
        'invalid_key'=>'OpenAI не приема ключа (401). Проверете актуалния API ключ и конфигурацията; не копирайте ключа в чата.',
        'access_denied'=>'Няма разрешение за тази API операция. Проверете правата на ключа, проекта и достъпа до модела.',
        'model_unavailable'=>'Моделът не е достъпен. Проверете OPENAI_MODEL и достъпа в OpenAI проекта.',
        'quota_exhausted'=>'Липсват API кредити или е достигнат разходен/usage лимит. Проверете API Billing и Limits, отделно от ChatGPT.',
        'rate_limited'=>'Достигнат е лимит на честотата на заявките. Проверете OpenAI Limits и опитайте по-късно.',
        'invalid_request'=>'OpenAI не приема параметрите на заявката. Проверете модела и съвместимостта му със Structured Outputs.',
        'provider_unavailable'=>'Услугата OpenAI временно е недостъпна. Опитайте отново по-късно.',
        'http_error'=>'Неочакван HTTP статус от услугата. Проверете конфигурацията и достъпа.',
        'tls_error'=>'Проблем с TLS/сертификатите в PHP. Проверете curl.cainfo и openssl.cafile; не изключвайте проверката на сертификати.',
        'timeout'=>'Времето за отговор изтече. Проверете мрежата и опитайте отново.',
        'dns_error'=>'PHP не успява да разреши адреса на API услугата. Проверете DNS и интернет връзката.',
        'network_error'=>'PHP не успява да се свърже с OpenAI. Проверете интернет връзката и локалните настройки.',
        'model_refusal'=>'Моделът отказа да върне отговор. Използва се резервният шаблон.',
        'incomplete_response'=>'Моделът върна незавършен резултат. Проверете избрания модел.',
        'empty_response'=>'API отговорът не съдържа текст за обяснение.',
        'invalid_json'=>'Върнатият отговор не е валиден JSON.',
        'facts_mismatch'=>'Моделът върна различни отчетни факти. Правилно е използван резервният текст.',
        'invalid_structure'=>'Върнатият отговор не отговаря на задължителната структура.',
        'invalid_phrases'=>'Моделът върна непозволена фраза. Правилно е използван резервният текст.',
        'internal_error'=>'Възникна локална грешка при обработката на AI заявката.',
    ];
    $this->error($messages[$result['reason']]??'Използван е резервен текст.');
    return 1;
})->purpose('Check the OpenAI configuration and validate one synthetic fee explanation');


Artisan::command('stripe:check {--config-only : Inspect test settings without an API request}',function(\App\Services\StripeGateway $gateway){
    $settings=$gateway->testConfiguration();
    $this->line('STRIPE_MODE: '.($settings['test_mode']?'test':'не е test'));
    $this->line('STRIPE_SECRET: '.($settings['secret_test']?'тестов ключ (скрит)':'липсва или не е тестов ключ'));
    $this->line('STRIPE_KEY: '.(!$settings['public_set']?'не е зададен (незадължителен за hosted Checkout)':($settings['public_test']?'тестов публичен ключ':'не е pk_test_')));
    $this->line('STRIPE_WEBHOOK_SECRET: '.($settings['webhook_set']?'зададен (скрит; форматът е проверен)':'липсва или не е whsec_'));
    $this->line('PHP cURL: '.($settings['curl']?'наличен':'липсва'));
    $this->line('Кеширана Laravel конфигурация: '.($settings['config_cached']?'да':'не'));
    if(!$settings['test_mode']||!$settings['secret_test']||!$settings['webhook_set']||
       ($settings['public_set']&&!$settings['public_test'])||!$settings['curl']){
        $this->error('Диагностика: configuration_invalid. Проверете само тестовите настройки; не се изпраща API заявка.');
        return 1;
    }
    if($this->option('config-only')){
        $this->info('Тестовата конфигурация е налична. API връзката и webhook още не са проверени.');
        return 0;
    }
    $this->line('Само четене на Stripe Checkout Sessions в sandbox. Не се създават поръчки или плащания.');
    $result=$gateway->checkTestConnection();
    if($result['http_status']!==null)$this->line('HTTP: '.$result['http_status']);
    $this->line('Диагностика: '.$result['reason']);
    if($result['reason']==='verified'){
        $this->info('OK: Stripe Test API е достъпен. Проверете webhook чрез действително тестово Checkout плащане.');
        return 0;
    }
    $messages=[
        'invalid_key'=>'Проверете secret key от избрания Stripe Sandbox.',
        'access_denied'=>'Проверете правата на ключа за Checkout Sessions.',
        'rate_limited'=>'Достигнат лимит на заявки; опитайте по-късно.',
        'invalid_request'=>'Stripe отказа заявката; проверете настройките в Sandbox.',
        'tls_error'=>'Проверете curl.cainfo и openssl.cafile в използвания PHP. Не изключвайте TLS проверката.',
        'network_error'=>'Проверете интернет връзката на PHP към Stripe.',
        'provider_error'=>'Stripe временно не върна успешен HTTP резултат.',
    ];
    $this->error($messages[$result['reason']]??'Тестовата API връзка не е потвърдена.');
    return 1;
})->purpose('Check Stripe sandbox credentials using one read-only API request');
