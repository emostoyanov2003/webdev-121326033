<?php
namespace Tests\Feature;

use App\Models\{EnglishChild,EnglishEnrollmentRequest,EnglishKindergartens,EnglishMonthlyFee,EnglishPayment,EnglishPaymentOrder,EnglishUser,EnglishVisit};
use App\Services\{StripeGateway,MonthlyFeeService,PaymentService,FeeExplanationService};
use App\Support\{AcademicYear,Money};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,Notification,Hash,Cache};
use Tests\TestCase;

class CourseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp():void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-26 12:00:00','Europe/Sofia')->utc());
        config(['course.demo'=>true,'services.stripe.mode'=>'demo','services.ai.enabled'=>false,'mail.default'=>'array']);
        Notification::fake();
        $this->seed();
    }

    private function account(string $login):EnglishUser
    { return EnglishUser::where('email',$login.'@example.test')->firstOrFail(); }
    private function child(string $name='Алекс'):EnglishChild
    { return EnglishChild::where('name',$name)->firstOrFail(); }
    private function asRole(string $login):static
    { $this->actingAs($this->account($login),'english');return $this; }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-1: parent can log in and all main parent pages render')]
    public function test_AC_1_parent_can_log_in_and_all_main_parent_pages_render():void
    {
        $this->post(route('english.login.submit'),['email'=>'parent@example.test','password'=>'DemoPass!2026'])->assertRedirect(route('english.home'));
        $child=$this->child();
        $this->get(route('english.home'))->assertOk()->assertSee('Алекс')->assertSee('Месечни такси')->assertDontSee('Ники Демо');
        $this->get(route('english.fees.index',$child->id))->assertOk()->assertSee('45,00 €')->assertSee('Обясни с AI');
        $this->get(route('english.visits.index',$child->id))->assertOk()->assertSee('двойно посещение');
        $this->get(route('english.payments.checkout',$child->id))->assertOk()->assertSee('ДЕМОНСТРАЦИОНЕН РЕЖИМ');
        $this->get(route('english.payments.index'))->assertOk()->assertSee('В брой');
        $this->get(route('english.children.edit',$child->id))->assertOk();
        $this->get(route('english.children.create'))->assertOk();
        $this->get(route('english.settings.index'))->assertOk();
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-11: admin and teacher pages and pdf reports render')]
    public function test_AC_11_admin_and_teacher_pages_and_pdf_reports_render():void
    {
        $this->asRole('admin');
        foreach(['english.home','english.kindergartens.index','english.kindergartens.create','english.users.index','english.users.create','english.enrollment_requests.index','english.visit_deletion_requests.index','english.payments.report','english.visits.report','english.payments.pending','english.payments.index'] as $name)
            $this->get(route($name))->assertOk();
        $kg=EnglishKindergartens::first();
        $this->get(route('english.kindergartens.edit',$kg->id))->assertOk();
        $this->get(route('english.payments.kindergartenHistory',['kindergarten'=>$kg->name]))->assertOk();
        $this->get(route('english.visits.report',['searched'=>1,'month'=>'2026-10']))->assertOk()->assertSee('Алекс');
        $this->get(route('english.payments.report.pdf'))->assertOk()->assertHeader('content-type','application/pdf');
        $this->get(route('english.visits.report.pdf',['searched'=>1,'month'=>'2026-10']))->assertOk()->assertHeader('content-type','application/pdf');
        $this->get(route('english.children.reference'))->assertOk()->assertHeader('content-type','application/pdf');
        $this->asRole('teacher');
        $this->get(route('english.home'))->assertOk()->assertSee('Алекс')->assertDontSee('Ники Демо');
        $this->get(route('english.attendance.index',['kindergarten'=>$this->child()->kindergarten,'group'=>$this->child()->group,'date'=>'2026-11-25']))->assertOk()->assertSee('Алекс');
        $this->get(route('english.payments.report'))->assertOk()->assertDontSee('Ники Демо');
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-2: parent registration enrollment and admin approval create relations')]
    public function test_AC_2_parent_registration_enrollment_and_admin_approval_create_relations():void
    {
        $this->post(route('english.register.submit'),[
            'name'=>'Нов','surname'=>'Демо','last_name'=>'Родител','email'=>'new.parent@example.test','phone'=>'0000000000','password'=>'DemoPass!2026','password_confirmation'=>'DemoPass!2026','terms'=>'1',
        ])->assertRedirect(route('english.home'));
        $parent=EnglishUser::where('email','new.parent@example.test')->firstOrFail();
        $this->assertEquals('user',$parent->role);$this->assertTrue(Hash::check('DemoPass!2026',$parent->password));
        $kg=EnglishKindergartens::first();$group=$kg->groups()->first();
        $this->post(route('english.children.store'),['name'=>'Ново','surname'=>'Демо','last_name'=>'Дете','kindergarten'=>$kg->name,'group'=>$group->name])->assertRedirect();
        $r=EnglishEnrollmentRequest::where('user_id',$parent->id)->firstOrFail();
        $this->assertEquals('pending',$r->status);
        $this->asRole('admin')->put(route('english.enrollment_requests.approve',$r->id),['kindergarten'=>$kg->name,'group'=>$group->name])->assertRedirect();
        $r->refresh();$this->assertEquals('approved',$r->status);
        $new=EnglishChild::findOrFail($r->child_id);
        $this->assertEquals($parent->id,$new->user_id);$this->assertEquals($kg->id,$new->kindergarten_id);$this->assertEquals($group->id,$new->kindergarten_group_id);
        Notification::assertSentTo($parent,\App\Notifications\EnglishEnrollmentRequestDecision::class);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-3: roles and teacher assignment are enforced in reads and attendance')]
    public function test_AC_3_roles_and_teacher_assignment_are_enforced_in_reads_and_attendance():void
    {
        $a=$this->child();$other=$this->child('Ники');
        $this->asRole('teacher');
        $this->post(route('english.attendance.store'),[
            'date'=>'2026-11-25','kindergarten'=>$a->kindergarten,'group'=>$a->group,'child_ids'=>[$a->id],'visit_types'=>[$a->id=>'double'],
        ])->assertRedirect();
        $v=EnglishVisit::where('child_id',$a->id)->whereDate('date','2026-11-25')->firstOrFail();
        $this->assertEquals(2,$v->visit_units);$this->assertTrue($v->present);
        $this->get(route('english.visits.index',$other->id))->assertNotFound();
        $this->get(route('english.attendance.index',['kindergarten'=>$other->kindergarten,'group'=>$other->group]))->assertNotFound();
        $this->get(route('english.kindergartens.index'))->assertForbidden();
        $this->asRole('parent')->get(route('english.visits.index',$other->id))->assertNotFound();
        $this->get(route('english.fees.index',$other->id))->assertNotFound();
        $this->postJson(route('english.fees.explain',$other->monthlyFees()->first()->id))->assertNotFound();
        $this->get(route('english.attendance.index'))->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-4: monthly calculation is persistent and uses saved tariff and discount')]
    public function test_AC_4_monthly_calculation_is_persistent_and_uses_saved_tariff_and_discount():void
    {
        $a=$this->child();$fee=$a->monthlyFees()->firstOrFail();
        $this->assertSame(4500,$fee->amount_cents);
        $this->assertSame(6,$fee->standard_count);$this->assertSame(2,$fee->double_count);$this->assertSame(10,$fee->total_units);
        $service=app(MonthlyFeeService::class);
        $fee2=$service->chargeChild($a->id,'2026-10');
        $this->assertSame($fee->id,$fee2->id);
        $a->groupRecord->update(['tax'=>'9.50']);$a->update(['discount'=>25]);
        $this->assertSame(4500,$service->chargeChild($a->id,'2026-10')->amount_cents);
        $this->assertSame('45.00',$a->fresh()->money_to_pay);
        $this->assertSame(1,$a->monthlyFees()->count());
        $a->visits()->create(['date'=>'2026-11-20','present'=>true,'visit_type'=>'standard','visit_units'=>1,'teacher_id'=>$this->account('teacher')->id]);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-01 17:00:00','Europe/Sofia')->utc());
        $this->artisan('fees:calculate',['--period'=>'2026-11'])->assertExitCode(0);
        $this->assertEquals(713,$a->monthlyFees()->whereDate('period','2026-11-01')->firstOrFail()->amount_cents);
        $this->artisan('fees:calculate',['--period'=>'2026-11'])->assertExitCode(0);
        $this->assertEquals(2,$a->monthlyFees()->count());$this->assertSame('52.13',$a->fresh()->money_to_pay);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-5: demo payment records only confirmed results and prevents duplicate payment')]
    public function test_AC_5_demo_payment_records_only_confirmed_results_and_prevents_duplicate_payment():void
    {
        $a=$this->child();$this->asRole('parent');
        $this->post(route('english.payments.start',$a->id))->assertRedirect();
        $order=$a->paymentOrders()->latest('id')->firstOrFail();
        $this->get(route('english.payments.result',$order->id))->assertOk()->assertSee('Симулирай успешно плащане');
        $this->post(route('english.payments.demoResult',$order->id),['decision'=>'decline'])->assertRedirect();
        $this->assertSame('failed',$order->fresh()->status);$this->assertSame('45.00',$a->fresh()->money_to_pay);
        $this->post(route('english.payments.start',$a->id))->assertRedirect();
        $order=$a->paymentOrders()->latest('id')->firstOrFail();
        $this->post(route('english.payments.demoResult',$order->id),['decision'=>'approve'])->assertRedirect();
        $this->post(route('english.payments.demoResult',$order->id),['decision'=>'approve'])->assertRedirect();
        $this->assertSame('paid',$order->fresh()->status);
        $this->assertSame('0.00',$a->fresh()->money_to_pay);
        $this->assertSame(1,$a->payments()->count());
        $payment=$a->payments()->firstOrFail();
        $this->assertEquals(4500,$payment->amount);$this->assertEquals(4500,$payment->allocations()->sum('amount_cents'));
        $this->get(route('english.payments.result',$order->id))->assertOk()->assertSee('Успешно плащане');
        $receipt=$this->get(route('english.payments.receipt',$payment->id))->assertOk();
        $this->assertStringStartsWith('%PDF',$receipt->getContent());
        $this->asRole('parent2')->get(route('english.payments.receipt',$payment->id))->assertNotFound();
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-6: manual pos payment records exact outstanding and cannot be repeated')]
    public function test_AC_6_manual_pos_payment_records_exact_outstanding_and_cannot_be_repeated():void
    {
        $a=$this->child('Ники');$amount=app(MonthlyFeeService::class)->balanceCents($a);
        $this->asRole('admin')->post(route('english.payments.manual',[$a->id,'pos']))->assertRedirect();
        $this->assertSame('0.00',$a->fresh()->money_to_pay);$p=$a->payments()->firstOrFail();
        $this->assertSame('pos',$p->payment_method);$this->assertSame($amount,$p->amount);
        $this->post(route('english.payments.manual',[$a->id,'pos']))->assertSessionHasErrors('payment');
        $this->assertSame(1,$a->payments()->count());
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-7: fee explanations are hidden until the parent requests them')]
    public function test_AC_7_fee_page_hides_explanation_until_parent_requests_it():void
    {
        $fee=$this->child()->monthlyFees()->firstOrFail();
        $this->asRole('parent');
        config(['services.ai.enabled'=>true,'services.ai.api_key'=>'local-test-placeholder']);
        Http::fake();
        $standard=app(FeeExplanationService::class)->fallback($fee);

        $this->get(route('english.fees.index',$fee->child_id))
            ->assertOk()
            ->assertSeeText('45,00 €')
            ->assertSeeText('Обясни с AI')
            ->assertSee('aria-controls="fee-explanation-'.$fee->id.'" aria-expanded="false"',false)
            ->assertSee('data-explanation-result hidden',false)
            ->assertSee('data-fallback="'.e($standard).'" tabindex="0" hidden></p>',false)
            ->assertDontSeeText($standard)
            ->assertDontSeeText('Стандартно обяснение')
            ->assertDontSeeText('резервен режим')
            ->assertDontSeeText('AI обяснение · проверено');

        // Staff retain their read-only explanation; only a parent can request the model.
        foreach(['admin','teacher'] as $role){
            $this->asRole($role);
            $this->get(route('english.fees.index',$fee->child_id))
                ->assertOk()
                ->assertSeeText($standard)
                ->assertDontSeeText('Обясни с AI');
        }
        Http::assertNothingSent();
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-7: ai uses only dto and validates model output with fallback')]
    public function test_AC_7_ai_uses_only_dto_and_validates_model_output_with_fallback():void
    {
        $fee=$this->child()->monthlyFees()->firstOrFail();
        $this->asRole('parent');
        $this->postJson(route('english.fees.explain',$fee->id))->assertOk()->assertJsonPath('source','template');
        config(['services.ai.enabled'=>true,'services.ai.api_key'=>'local-test-placeholder']);
        $facts=$fee->explanationFacts();
        $plan=[
            'layout'=>'calculation',
            'period'=>'Ето разбивката: {{period}}.',
            'attendance'=>'За този период {{attendance}}.',
            'tariff'=>'При изчисляването {{tariff}}.',
            'discount'=>'За тази такса {{discount}}.',
            'charge'=>'В резултат {{charge}}.',
            'paid'=>'{{paid}}.',
            'due'=>'В обобщение {{due}}.',
        ];
        $data=['facts'=>$facts,'explanation'=>$plan];
        $bad=$data;$bad['facts']['amount_cents']=99999;
        Http::fake(['api.openai.com/*'=>Http::sequence()
            ->push(['choices'=>[['message'=>['content'=>json_encode($data,JSON_UNESCAPED_UNICODE)]]]],200)
            ->push(['choices'=>[['message'=>['content'=>json_encode($bad)]]]],200)]);
        $endpoint=route('english.fees.explain',$fee->id);
        $verified=$this->postJson($endpoint)->assertOk()->assertJsonPath('source','ai');
        $this->assertStringContainsString('Ето разбивката:', $verified->json('explanation'));
        $this->assertStringContainsString('45,00 €',$verified->json('explanation'));
        $this->assertEqualsCanonicalizing(['source','explanation'],array_keys($verified->json()));
        // A valid cached explanation is reused; no additional provider request.
        $this->postJson($endpoint)->assertOk()->assertJsonPath('source','ai');
        Http::assertSentCount(1);
        Http::assertSent(function($request)use($facts,$plan){
            $body=$request->data();$sent=json_decode($body['messages'][1]['content'],true);
            $schema=$body['response_format']['json_schema']['schema'];
            return $sent===$facts&&!str_contains($body['messages'][1]['content'],'example.test')
                &&!array_key_exists('child_id',$sent)&&!array_key_exists('user_id',$sent)
                &&$body['store']===false&&$body['response_format']['json_schema']['strict']===true
                &&$schema['properties']['explanation']['required']===array_keys($plan)
                &&in_array($plan['period'],$schema['properties']['explanation']['properties']['period']['enum'],true);
        });
        Cache::flush();
        $this->postJson(route('english.fees.explain',$fee->id))->assertOk()->assertJsonPath('source','template');
        $this->assertSame(4500,$fee->fresh()->amount_cents);
        $invalid=$data;$invalid['explanation']['due']='{{due}}. 999 EUR.';
        $this->assertNull(app(FeeExplanationService::class)->validateOutput($invalid,$facts));
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-8: stripe checkout and verified webhook')]
    public function test_AC_8_stripe_checkout_and_verified_webhook():void
    {
        config(['services.stripe.mode'=>'test','services.stripe.secret'=>'sk_test_local_fixture','services.stripe.webhook_secret'=>'whsec_local_fixture']);
        $a=$this->child();$service=app(PaymentService::class);
        $gateway=app(StripeGateway::class);
        $order=$service->openOrder($a,$gateway,$this->account('parent'));
        $session=['id'=>'cs_test_local_fixture','mode'=>'payment','livemode'=>false,'status'=>'complete','payment_status'=>'paid','currency'=>'eur',
            'amount_total'=>4500,'payment_intent'=>'pi_local_fixture','metadata'=>['course_order_id'=>(string)$order->id,'order_nonce'=>$order->nonce]];
        $payload=json_encode(['id'=>'evt_fixture','object'=>'event','type'=>'checkout.session.completed','data'=>['object'=>$session]]);
        $time=time();$signature='t='.$time.',v1='.hash_hmac('sha256',$time.'.'.$payload,'whsec_local_fixture');
        $this->call('POST',route('english.stripe.webhook'),[],[],[],['HTTP_STRIPE_SIGNATURE'=>'invalid','CONTENT_TYPE'=>'application/json'],$payload)->assertStatus(400);
        $this->assertSame('45.00',$a->fresh()->money_to_pay);
        for($i=0;$i<2;$i++)$this->call('POST',route('english.stripe.webhook'),[],[],[],['HTTP_STRIPE_SIGNATURE'=>$signature,'CONTENT_TYPE'=>'application/json'],$payload)->assertOk();
        $this->assertSame('paid',$order->fresh()->status);$this->assertSame('0.00',$a->fresh()->money_to_pay);
        $this->assertSame(1,$a->payments()->count());$this->assertSame('stripe',$a->payments()->first()->payment_method);
        $this->assertSame('cs_test_local_fixture',$a->payments()->first()->stripe_session_id);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-9: admin can create kindergarten and change tariff without changing history')]
    public function test_AC_9_admin_can_create_kindergarten_and_change_tariff_without_changing_history():void
    {
        $this->asRole('admin');
        $teacher=$this->account('teacher');
        $shared=$this->account('teacher.shared');
        $this->post(route('english.kindergartens.store'),[
            'name'=>'ДГ „Тестова“','groups'=>[['name'=>'Група А','tax'=>'7.20']],
            'teacher_ids'=>[$teacher->id,$shared->id],
        ])->assertRedirect()->assertSessionDoesntHaveErrors();
        $new=EnglishKindergartens::where('name','ДГ „Тестова“')->firstOrFail();
        $this->assertSame(2,$new->teachers()->count());
        $this->assertSame('7.20',$new->groups()->first()->tax);
        $a=$this->child();$kg=$a->kindergartenRecord;
        $groups=$kg->groups->map(fn($g)=>['id'=>$g->id,'name'=>$g->id===$a->kindergarten_group_id?'Преименувана група':$g->name,'tax'=>$g->id===$a->kindergarten_group_id?'8.50':$g->tax])->all();
        $this->put(route('english.kindergartens.update',$kg->id),['name'=>'ДГ „Демо 1 обновена“','groups'=>$groups,'teacher_ids'=>$kg->teachers()->pluck('english_users.id')->all()])->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame('Преименувана група',$a->fresh()->group);
        $this->assertSame('ДГ „Демо 1 обновена“',$a->fresh()->kindergarten);
        $this->assertSame(4500,$a->monthlyFees()->firstOrFail()->amount_cents);
        $this->put(route('english.children.updateDiscount',$a->id),['discount'=>17])->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame(17,$a->fresh()->discount);
        $this->assertSame(10,$a->monthlyFees()->firstOrFail()->discount_percent);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-10: invoiced visits cannot be deleted and recent visit can be edited')]
    public function test_AC_10_invoiced_visits_cannot_be_deleted_and_recent_visit_can_be_edited():void
    {
        $a=$this->child();$billed=$a->visits()->firstOrFail();
        $this->asRole('admin')->delete(route('english.visits.destroy',[$a->id,$billed->id]))->assertSessionHasErrors('date');
        $this->assertNotNull($billed->fresh());
        $this->asRole('teacher')->post(route('english.visits.store',$a->id),['date_1'=>'2026-11-25','visit_type_1'=>'standard'])->assertRedirect()->assertSessionDoesntHaveErrors();
        $v=$a->visits()->whereDate('date','2026-11-25')->firstOrFail();
        $this->get(route('english.visits.edit',[$a->id,$v->id]))->assertOk();
        $this->put(route('english.visits.update',[$a->id,$v->id]),['date'=>'2026-11-25','visit_type'=>'double'])->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame(2,$v->fresh()->visit_units);
        $this->travel(21)->minutes();
        $this->get(route('english.visits.edit',[$a->id,$v->id]))->assertForbidden();
    }

}
