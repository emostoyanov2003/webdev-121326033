<?php
namespace Tests\Feature;

use App\Models\{EnglishChild,EnglishEnrollmentRequest,EnglishKindergartens,EnglishMonthlyFee,EnglishUser,EnglishVisitDeletionRequest,EnglishApiSession,EnglishPaymentOrder};
use App\Services\{ApiSessionService,GoogleLoginService,EnrollmentService,ChildService,StripeGateway,PaymentService,CourseRecordsService,MonthlyFeeService,FeeExplanationService,McpDataReader};
use App\Notifications\{EnglishResetPassword,EnglishPaymentReminder,EnglishEnrollmentRequestDecision,EnglishVisitDeletionRequestDecision,EnglishChildTaxCalculated};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth,Cache,Hash,Http,Notification,Password};
use Illuminate\Validation\ValidationException;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class CourseRequirementsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp():void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-26 12:00:00','Europe/Sofia')->utc());
        config(['course.demo'=>true,'course.demo_password'=>'DemoPass!2026','services.stripe.mode'=>'demo','services.ai.enabled'=>false,'mail.default'=>'array']);
        Notification::fake();$this->seed();
        Http::preventStrayRequests();
    }
    private function actor(string $type):EnglishUser{return EnglishUser::where('email',$type.'@example.test')->firstOrFail();}
    private function child(string $name='Алекс'):EnglishChild{return EnglishChild::where('name',$name)->firstOrFail();}
    private function asActor(string $type):static{$this->actingAs($this->actor($type),'english');return $this;}
    private function childData(EnglishChild $child):array
    {return ['name'=>$child->name,'surname'=>$child->surname,'last_name'=>$child->last_name,'kindergarten'=>$child->kindergarten,'group'=>$child->group];}

    #[\PHPUnit\Framework\Attributes\TestDox('AC-12: google verified email reuses local account and session')]
    public function test_AC_12_google_verified_email_reuses_local_account_and_session():void
    {
        $local=$this->actor('parent');$local->update(['email'=>'course-parent@gmail.com']);
        config(['services.google.client_id'=>'fixture-client','services.google.client_secret'=>'fixture-client-secret','services.google.redirect_uri'=>'http://localhost/english/auth/google/callback']);
        $this->get(route('english.login'))->assertSee('Вход с Google');
        $redirect=$this->get(route('english.google.start'))->assertRedirect();
        $url=$redirect->headers->get('Location');parse_str(parse_url($url,PHP_URL_QUERY),$params);
        $this->assertSame('S256',$params['code_challenge_method']);
        $this->assertSame('openid email profile',$params['scope']);
        $flow=session('google_oauth');
        $this->assertSame($flow['state'],$params['state']);
        Http::fake([
            'oauth2.googleapis.com/token'=>Http::response(['access_token'=>'fixture-provider-token'],200),
            'openidconnect.googleapis.com/v1/userinfo'=>Http::response(['sub'=>'provider-subject-1','email'=>'course-parent@gmail.com','email_verified'=>true,'given_name'=>'Родител','family_name'=>'Демо'],200),
        ]);
        $this->get(route('english.google.callback',['state'=>$flow['state'],'code'=>'temporary-code']))->assertRedirect(route('english.home'));
        $this->assertAuthenticatedAs($local->fresh(),'english');
        $this->assertSame(1,EnglishUser::where('email','course-parent@gmail.com')->count());
        $this->assertSame('provider-subject-1',$local->fresh()->google_subject);
        $this->get(route('english.home'))->assertOk()->assertSee('Алекс');
        Http::assertSent(fn($r)=>str_contains($r->url(),'oauth2.googleapis.com/token')&&$r['code_verifier']===$flow['verifier']);
        $this->post(route('english.logout'))->assertRedirect(route('english.login'));
        $this->post(route('english.login.submit'),['email'=>'course-parent@gmail.com','password'=>'DemoPass!2026'])->assertRedirect(route('english.home'));
        $this->assertAuthenticatedAs($local->fresh(),'english');
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-12: unverified social email and missing state do not link')]
    public function test_AC_12_unverified_social_email_and_missing_state_do_not_link():void
    {
        $user=$this->actor('parent');$user->update(['email'=>'parent-fixture@gmail.com']);
        $google=app(GoogleLoginService::class);
        try{$google->account(['sub'=>'unverified','email'=>$user->email,'email_verified'=>false]);$this->fail('Unverified email accepted.');}
        catch(ValidationException $e){$this->assertNull($user->fresh()->google_subject);}
        $this->get(route('english.google.callback',['code'=>'x','state'=>'x']))->assertRedirect(route('english.login'))->assertSessionHasErrors('google');
        $this->get(route('english.google.start'))->assertRedirect(route('english.login'))->assertSessionHasErrors('google');
        config(['services.google.client_id'=>'fixture','services.google.client_secret'=>'fixture','services.google.redirect_uri'=>'']);
        Http::fake(['oauth2.googleapis.com/token'=>Http::response([],503)]);
        $this->get(route('english.google.start'))->assertRedirect();
        $flow=session('google_oauth');
        $this->get(route('english.google.callback',['code'=>'x','state'=>$flow['state']]))->assertRedirect(route('english.login'))->assertSessionHasErrors('google');
        $this->assertGuest('english');
        $new=$google->account(['sub'=>'new-sub','email'=>'new-fixture@gmail.com','email_verified'=>true,'given_name'=>'Нова','family_name'=>'Демо']);
        $this->assertSame('user',$new->role);
        $this->assertSame($new->id,$google->account(['sub'=>'new-sub','email'=>'new-fixture@gmail.com','email_verified'=>true])->id);
        $this->assertNotNull($new->email_verified_at);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-2: a Google parent saves settings and accepts terms with the first application')]
    public function test_AC_2_google_parent_accepts_terms_with_first_application():void
    {
        $parent = app(GoogleLoginService::class)->account([
            'sub' => 'prospective-parent',
            'email' => 'prospective-parent@gmail.com',
            'email_verified' => true,
        ]);
        $this->actingAs($parent, 'english');
        $this->get(route('english.settings.index'))->assertOk()
            ->assertDontSee('name="terms"', false)
            ->assertDontSeeText('Създай MCP сесия');
        $this->put(route('english.settings.update'), [
            'name' => $parent->name,
            'surname' => $parent->surname,
            'last_name' => $parent->last_name,
            'email' => $parent->email,
            'phone' => '0000002222',
        ])->assertRedirect(route('english.home'))->assertSessionDoesntHaveErrors();
        $this->assertSame('0000002222', $parent->fresh()->phone);
        $this->assertNull($parent->fresh()->terms_accepted_at);

        $application = ['name'=>'Ново','surname'=>'Демо','last_name'=>'Дете','kindergarten'=>'Демо ДГ','group'=>'1А'];
        $this->get(route('english.children.create'))->assertOk()->assertSee('name="terms"', false);
        $this->postJson(route('course.api.applications.create'), $application)
            ->assertUnprocessable()->assertJsonValidationErrors('terms');
        $this->assertDatabaseMissing('english_enrollment_requests', ['user_id' => $parent->id]);
        $this->assertNull($parent->fresh()->terms_accepted_at);

        $this->postJson(route('course.api.applications.create'), $application + ['terms' => '1'])->assertCreated();
        $accepted = $parent->fresh()->terms_accepted_at;
        $this->assertNotNull($accepted);
        $this->assertDatabaseHas('english_enrollment_requests', ['user_id' => $parent->id, 'name' => 'Ново', 'status' => 'pending']);

        $this->actingAs($parent->fresh(), 'english');
        $this->get(route('english.children.create'))->assertOk()->assertDontSee('name="terms"', false);
        $this->travel(1)->minute();
        $this->post(route('english.children.store'), array_replace($application, ['name' => 'Второ']))
            ->assertRedirect(route('english.home'))->assertSessionDoesntHaveErrors();
        $this->assertEquals($accepted, $parent->fresh()->terms_accepted_at);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-13: rest creates edits and cancels only owned records')]
    public function test_AC_13_rest_creates_edits_and_cancels_only_owned_records():void
    {
        $parent=$this->actor('parent');$a=$this->child();$other=$this->child('Ники');
        $this->getJson(route('course.api.children'))->assertUnauthorized();
        $this->asActor('parent')->getJson(route('course.api.me'))->assertOk()->assertJsonPath('id',$parent->id);
        $this->getJson(route('course.api.children'))->assertOk()->assertJsonCount(2,'data');
        $this->get(route('english.home'))->assertOk();
        $this->getJson(route('course.api.children'),['X-Requested-With'=>'XMLHttpRequest'])->assertOk();
        $this->post(route('english.cookies.accept'))->assertRedirect(route('english.home'));
        $this->getJson(route('course.api.children',['academic_year'=>'bad']))->assertUnprocessable();
        $this->getJson(route('course.api.visits',$a->id))->assertOk()->assertJsonCount(8,'data');
        $this->getJson(route('course.api.visits',$other->id))->assertNotFound();
        $this->getJson(route('course.api.fees',$a->id))->assertOk()->assertJsonPath('data.0.amount_cents',4500);
        $this->getJson(route('course.api.payments'))->assertOk()->assertJsonCount(1,'data');
        $this->getJson(route('course.api.applications'))->assertOk()->assertJsonCount(1,'data');
        $this->getJson(route('course.api.explain',$a->monthlyFees()->first()->id))->assertOk()->assertJsonPath('source','template');
        $this->getJson(route('course.api.lectures'))->assertOk()->assertJsonCount(10,'data');
        $this->getJson(route('course.api.lecture',5))->assertOk()->assertJsonPath('data.number',5);
        $this->getJson(route('course.api.lecture',99))->assertNotFound();
        $data=['name'=>'Нов тест','surname'=>'Демо','last_name'=>'Дете','kindergarten'=>$a->kindergarten,'group'=>$a->group];
        $r=$this->postJson(route('course.api.applications.create'),$data)->assertCreated();
        $id=$r->json('id');
        $this->postJson(route('course.api.applications.create'),$data)->assertUnprocessable();
        $this->asActor('parent2')->deleteJson(route('course.api.applications.delete',$id))->assertNotFound();
        $this->assertDatabaseHas('english_enrollment_requests',['id'=>$id]);
        $this->asActor('parent')->deleteJson(route('course.api.applications.delete',$id))->assertOk();
        $this->assertDatabaseMissing('english_enrollment_requests',['id'=>$id]);
        $this->putJson(route('course.api.children.update',$other->id),$this->childData($other))->assertNotFound();
        $this->putJson(route('course.api.children.update',$a->id),array_replace($this->childData($a),['name'=>'Алекс обновен','discount'=>100]))->assertOk();
        $this->assertSame('Алекс обновен',$a->fresh()->name);$this->assertSame(10,$a->fresh()->discount);
        // Normal HTML form uses the identical service and is a no-JS fallback.
        $this->put(route('english.children.update',$a->id),$this->childData($a))->assertRedirect();
        $this->assertSame('Алекс',$a->fresh()->name);
        $this->asActor('teacher')->putJson(route('course.api.children.update',$a->id),$this->childData($a))->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-14: mcp session is hashed scoped read only and revocable')]
    public function test_AC_14_mcp_session_is_hashed_scoped_read_only_and_revocable():void
    {
        $parent=$this->actor('parent');
        $this->asActor('parent')->post(route('english.mcp.issue'))->assertOk()->assertSee('Токенът е създаден');
        $record=EnglishApiSession::where('user_id',$parent->id)->firstOrFail();
        $this->assertSame(64,strlen($record->token_hash));
        $sessions=app(ApiSessionService::class);
        $token=$sessions->issue($parent,'test-session');
        $this->assertDatabaseHas('english_api_sessions',['token_hash'=>hash('sha256',$token)]);
        $this->assertDatabaseMissing('english_api_sessions',['token_hash'=>$token]);
        // Token access, not a cookie, is used for the API.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(route('course.api.children'))->assertOk()->assertJsonCount(2,'data');
        $this->withToken($token)->getJson(route('course.api.fees',$this->child('Ники')->id))->assertNotFound();
        $this->withToken($token)->deleteJson(route('course.api.applications.delete',EnglishEnrollmentRequest::first()->id))->assertForbidden();
        $sessions->revoke($parent,'test-session');$this->assertNull($sessions->resolve($token));
        $this->withToken($token)->getJson(route('course.api.children'))->assertUnauthorized();
        $this->assertNull($sessions->resolve('invalid'));
        $token=$sessions->issue($this->actor('teacher'),'teacher-session');
        $this->assertSame('teacher',$sessions->resolve($token)->role);
        $this->travel(121)->minutes();$this->assertNull($sessions->resolve($token));
        // Admin accounts cannot create an MCP credential.
        $this->flushHeaders();
        $this->asActor('admin')->post(route('english.mcp.issue'))->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-14: browser demonstration issues and revokes its own read-only session')]
    public function test_AC_14_mcp_browser_demonstration_uses_a_separate_session():void
    {
        $this->get(route('english.mcp.demo'))->assertRedirect(route('english.login'));
        $this->asActor('admin')->get(route('english.mcp.demo'))->assertForbidden();
        $this->postJson(route('english.mcp.demo.issue'))->assertForbidden();

        $parent = $this->actor('parent');
        $this->asActor('parent')->get(route('english.mcp.demo'))->assertOk()->assertSeeText('Стартирай демонстрацията');
        $this->withCookie(config('session.cookie'), app('session.store')->getId())->withCredentials();
        $manual = $this->post(route('english.mcp.issue'))->assertOk()->viewData('token');
        $issued = $this->postJson(route('english.mcp.demo.issue'))->assertCreated();
        $this->assertStringContainsString('no-store', $issued->headers->get('Cache-Control'));
        $demo = $issued->json('token');
        $this->assertNotSame($manual, $demo);

        $this->withToken($demo)->getJson(route('course.api.children'))->assertOk()->assertJsonCount(2, 'data');
        $this->withToken($demo)->getJson(route('course.api.fees', $this->child('Ники')->id))->assertNotFound();
        $this->withToken($demo)->postJson(route('course.api.applications.create'))->assertForbidden();

        $this->flushHeaders();
        $this->deleteJson(route('english.mcp.demo.revoke'))->assertOk()->assertJsonPath('status', 'revoked');
        $this->withToken($demo)->getJson(route('course.api.children'))->assertUnauthorized();
        $this->withToken($manual)->getJson(route('course.api.children'))->assertOk();

        $this->flushHeaders();
        $activeDemo = $this->postJson(route('english.mcp.demo.issue'))->assertCreated()->json('token');
        $this->post(route('english.logout'))->assertRedirect(route('english.login'));
        $sessions = app(ApiSessionService::class);
        $this->assertNull($sessions->resolve($manual));
        $this->assertNull($sessions->resolve($activeDemo));
        $this->assertSame(0, EnglishApiSession::where('user_id', $parent->id)->count());
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-15: all roles load protected views, API data and documents through MCP')]
    public function test_AC_15_application_data_loads_through_mcp_for_all_roles():void
    {
        $this->get(route('health'))->assertOk()->assertJsonPath('status', 'ok');
        $this->get(route('english.home'))->assertRedirect(route('english.login'))->assertHeaderMissing('X-Data-Transport');
        $this->asActor('parent')->get(route('english.home'))->assertOk()
            ->assertHeader('X-Data-Transport', 'MCP')->assertViewIs('english.home')->assertSeeText('Алекс');
        $this->get(route('english.fees.index', $this->child()->id))->assertOk()->assertHeader('X-Data-Transport', 'MCP');
        $this->getJson(route('course.api.children'))->assertOk()->assertHeader('X-Data-Transport', 'MCP')->assertJsonCount(2, 'data');
        $this->getJson(route('course.api.fees', $this->child('Ники')->id))->assertNotFound();

        $this->asActor('teacher')->get(route('english.attendance.index'))->assertOk()->assertHeader('X-Data-Transport', 'MCP');
        $this->get(route('english.users.index'))->assertForbidden();

        $this->asActor('admin')->get(route('english.users.index'))->assertOk()->assertHeader('X-Data-Transport', 'MCP');
        $this->get(route('english.kindergartens.index'))->assertOk()->assertHeader('X-Data-Transport', 'MCP');
        $pdf = $this->get(route('english.payments.report.pdf', ['searched' => 1, 'month' => '2026-10']))
            ->assertOk()->assertHeader('X-Data-Transport', 'MCP')->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-15: the MCP transport preserves bytes and a missing runtime fails the read')]
    public function test_AC_15_mcp_data_exchange_and_unavailable_runtime():void
    {
        $reads = 0;
        $document = str_repeat("Данни\0%PDF\xff\n", 4096);
        $loaded = app(McpDataReader::class)->read(function () use ($document, &$reads): string {
            $reads++;

            return $document;
        });
        $this->assertSame($document, $loaded);
        $this->assertSame(1, $reads);

        config(['course.mcp_node_binary' => base_path('mcp-server/missing-node-executable')]);
        $this->asActor('parent')->getJson(route('course.api.children'))->assertStatus(503)
            ->assertHeaderMissing('X-Data-Transport')->assertJsonMissingPath('data');
        $this->get(route('health'))->assertStatus(503)->assertJsonPath('status', 'unavailable');
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-16: admin manages accounts assignment and parent profile')]
    public function test_AC_16_admin_manages_accounts_assignment_and_parent_profile():void
    {
        $this->asActor('admin');
        $this->get(route('english.users.search',['q'=>'Преподавател']))->assertOk()->assertSee('Преподавател');
        $kg=EnglishKindergartens::first();
        $data=['name'=>'Нов','surname'=>'Демо','last_name'=>'Учител','email'=>'new-teacher@example.test','phone'=>'0000000000','password'=>'LocalTestPassword!','password_confirmation'=>'LocalTestPassword!','role'=>'teacher','kindergarten_ids'=>[$kg->id]];
        $this->post(route('english.users.store'),$data)->assertRedirect()->assertSessionDoesntHaveErrors();
        $teacher=EnglishUser::where('email',$data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'],$teacher->password));
        $this->assertSame(1,$teacher->kindergartens()->count());
        $this->get(route('english.users.role',$teacher->id))->assertOk();
        $this->put(route('english.users.roleUpdate',$teacher->id),['role'=>'teacher','kindergarten_ids'=>[]])->assertRedirect();
        $this->assertSame(0,$teacher->fresh()->kindergartens()->count());
        $this->delete(route('english.users.destroy',$teacher->id))->assertRedirect();
        $this->assertNull($teacher->fresh());
        $this->put(route('english.users.roleUpdate',$this->actor('admin')->id),['role'=>'user'])->assertSessionHasErrors('role');
        $this->delete(route('english.users.destroy',$this->actor('parent')->id))->assertSessionHasErrors('user');
        $parent=$this->actor('parent');$this->asActor('parent');
        $this->put(route('english.settings.update'),['name'=>'Обновен','surname'=>$parent->surname,'last_name'=>$parent->last_name,'email'=>$parent->email,'phone'=>'0000001111','password'=>'NewLocalTestPass!','password_confirmation'=>'NewLocalTestPass!'])->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->assertSame('0000001111',$parent->fresh()->phone);
        $this->assertTrue(Hash::check('NewLocalTestPass!',$parent->fresh()->password));
        $this->assertSame('Обновен',$this->child()->fresh()->parent_name);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-17: visit deletion requests and admin signout preserve history')]
    public function test_AC_17_visit_deletion_requests_and_admin_signout_preserve_history():void
    {
        $a=$this->child();$this->asActor('teacher');
        $this->get(route('english.visits.create',$a->id))->assertOk();
        $this->post(route('english.visits.store',$a->id),['date_1'=>'2026-11-23','date_2'=>'2026-11-24','visit_type_1'=>'standard','visit_type_2'=>'double'])->assertRedirect();
        $v1=$a->visits()->whereDate('date','2026-11-23')->firstOrFail();$v2=$a->visits()->whereDate('date','2026-11-24')->firstOrFail();
        $this->get(route('english.visits.delete_request.create',[$a->id,$v1->id]))->assertOk();
        $this->post(route('english.visits.delete_request.store',[$a->id,$v1->id]),['reason'=>'Дублиран отчет'])->assertRedirect()->assertSessionDoesntHaveErrors();
        $this->post(route('english.visits.delete_request.store',[$a->id,$v2->id]),['reason'=>'Грешен ден'])->assertRedirect();
        $r1=EnglishVisitDeletionRequest::where('visit_id',$v1->id)->firstOrFail();$r2=EnglishVisitDeletionRequest::where('visit_id',$v2->id)->firstOrFail();
        $this->asActor('admin')->get(route('english.visit_deletion_requests.index'))->assertOk();
        $this->put(route('english.visit_deletion_requests.approve',$r1->id))->assertRedirect();
        $this->put(route('english.visit_deletion_requests.reject',$r2->id))->assertRedirect();
        $this->assertNull($v1->fresh());$this->assertNotNull($v2->fresh());
        $this->assertSame('approved',$r1->fresh()->status);$this->assertSame('rejected',$r2->fresh()->status);
        Notification::assertSentTo($this->actor('teacher'),EnglishVisitDeletionRequestDecision::class);
        $this->delete(route('english.visits.destroy',[$a->id,$v2->id]))->assertRedirect();
        $this->assertNull($v2->fresh());
        $this->put(route('english.children.signOut',$a->id))->assertRedirect();$this->assertSame(1,$a->fresh()->status);
        $this->put(route('english.children.signUp',$a->id))->assertRedirect();$this->assertSame(0,$a->fresh()->status);
        $this->delete(route('english.children.destroy',$a->id))->assertSessionHasErrors('child');
        $this->assertNotNull($a->fresh());$this->assertSame('45.00',$a->fresh()->money_to_pay);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-18: enrollment rejection and academic year filters')]
    public function test_AC_18_enrollment_rejection_and_academic_year_filters():void
    {
        $this->asActor('admin');
        $a=EnglishEnrollmentRequest::first();
        $this->get(route('english.enrollment_requests.index',['status'=>'all']))->assertOk();
        $this->put(route('english.enrollment_requests.reject',$a->id),['rejection_reason'=>'Групата е запълнена.'])->assertRedirect();
        $this->assertSame('rejected',$a->fresh()->status);
        Notification::assertSentTo($this->actor('parent'),EnglishEnrollmentRequestDecision::class);
        $this->get(route('english.children.search',['q'=>'Алекс','kindergarten'=>$this->child()->kindergarten,'group'=>$this->child()->group,'paid'=>'unpaid']))->assertOk()->assertSee('Алекс');
        $this->get(route('english.payments.report',['q'=>'Алекс','kindergarten'=>$this->child()->kindergarten,'group'=>$this->child()->group,'paid'=>'unpaid']))->assertOk();
        $this->get(route('english.visits.report',['searched'=>1,'month'=>'2026-10','q'=>'Алекс','kindergarten'=>$this->child()->kindergarten,'group'=>$this->child()->group,'visit_type'=>'double']))->assertOk();
        $this->get(route('english.children.discount',$this->child()->id))->assertOk();
        $this->post(route('english.academic-year.update'),['academic_year'=>'2025-2026'])->assertRedirect();
        $this->get(route('english.home'))->assertOk()->assertDontSee('Алекс Демо');
        $this->post(route('english.academic-year.update'),['academic_year'=>'2026-2027'])->assertRedirect();
        $this->get(route('english.home'))->assertSee('Алекс');
        $this->post(route('english.academic-year.update'),['academic_year'=>'invalid'])->assertSessionHasErrors('academic_year');
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-19: password reset and notifications have human readable messages')]
    public function test_AC_19_password_reset_and_notifications_have_human_readable_messages():void
    {
        $user=$this->actor('parent');
        $this->get(route('english.register'))->assertOk();
        $this->get(route('english.password.request'))->assertOk();
        $this->post(route('english.login.submit'),['email'=>$user->email,'password'=>'incorrect'])->assertSessionHasErrors('email');
        $this->post(route('english.password.email'),['email'=>$user->email])->assertRedirect();
        Notification::assertSentTo($user,EnglishResetPassword::class);
        $token=Password::broker('english')->createToken($user);
        $this->get(route('english.password.reset',['token'=>$token,'email'=>$user->email]))->assertOk();
        $this->post(route('english.password.update'),['token'=>$token,'email'=>$user->email,'password'=>'ResetFixture!123','password_confirmation'=>'ResetFixture!123'])->assertRedirect(route('english.login'));
        $this->assertTrue(Hash::check('ResetFixture!123',$user->fresh()->password));
        $fee=$this->child()->monthlyFees()->first();
        $notification=new EnglishChildTaxCalculated($fee);
        $this->assertStringContainsString('такса',$notification->toMail($user)->subject);
        $this->assertNotEmpty((new EnglishPaymentReminder($fee))->toMail($user)->subject);
        $this->assertNotEmpty((new EnglishEnrollmentRequestDecision(EnglishEnrollmentRequest::first(),false,null))->toMail($user)->subject);
        $this->assertNotEmpty((new EnglishResetPassword('test-reset-token'))->toMail($user)->subject);
        $this->artisan('fees:remind')->assertExitCode(0);
        Notification::assertSentTo($user,EnglishPaymentReminder::class);
        $this->get(route('health'))->assertOk()->assertJsonPath('status','ok');
    }

    #[\PHPUnit\Framework\Attributes\TestDox('AC-20: stripe sdk creates hosted checkout and reconciles paid session')]
    public function test_AC_20_stripe_sdk_creates_hosted_checkout_and_reconciles_paid_session():void
    {
        config(['services.stripe.mode'=>'test','services.stripe.secret'=>'sk_test_local_fixture','services.stripe.webhook_secret'=>'whsec_local_fixture']);
        $a=$this->child();$calls=[];
        // Exercise the actual SDK methods with an isolated transport, not a live network.
        $transport=new class($calls) implements ClientInterface {
            public array $calls=[];public ?array $session=null;
            public function __construct(array &$calls){$this->calls=&$calls;}
            public function request($method,$absUrl,$headers,$params,$hasFile,$apiMode='v1',$maxNetworkRetries=null){
                $this->calls[]=[$method,$absUrl,$params];
                if(strtolower($method)==='post'){
                    $meta=$params['metadata'];
                    $this->session=['id'=>'cs_test_course_fixture','object'=>'checkout.session','mode'=>'payment','livemode'=>false,'status'=>'open','payment_status'=>'unpaid','currency'=>'eur','amount_total'=>4500,
                        'metadata'=>$meta,'url'=>'https://checkout.stripe.com/c/pay/test-fixture','payment_intent'=>null];
                }
                return [json_encode($this->session),200,[]];
            }
        };
        $gateway=new StripeGateway($transport);$this->app->instance(StripeGateway::class,$gateway);
        $this->asActor('parent')->post(route('english.payments.start',$a->id))->assertRedirect('https://checkout.stripe.com/c/pay/test-fixture');
        $order=$a->paymentOrders()->firstOrFail();
        $this->assertSame('cs_test_course_fixture',$order->stripe_session_id);
        $this->assertSame(4500,$calls[0][2]['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('45.00',$a->fresh()->money_to_pay);
        $this->get(route('english.payments.result',$order->id))->assertOk();$this->assertSame('review',$order->fresh()->status);
        $transport->session['payment_status']='paid';$transport->session['status']='complete';$transport->session['payment_intent']='pi_course_fixture';
        $this->asActor('admin')->post(route('english.payments.check',$order->id))->assertRedirect();
        $this->assertSame('0.00',$a->fresh()->money_to_pay);
        $this->assertSame(1,$a->payments()->count());
        \Stripe\ApiRequestor::setHttpClient(new \Stripe\HttpClient\CurlClient());
    }
}
