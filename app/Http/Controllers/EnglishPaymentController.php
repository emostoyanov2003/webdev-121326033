<?php
namespace App\Http\Controllers;

use App\Models\{EnglishChild,EnglishKindergartens,EnglishMonthlyFee,EnglishPayment,EnglishPaymentOrder};
use App\Services\{MonthlyFeeService,PaymentService,StripeGateway};
use App\Support\{AcademicYear,Money};
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Throwable;

class EnglishPaymentController extends Controller
{
    private function child(Request $request,int $id): EnglishChild
    { return app(\App\Services\AccessService::class)->child($request->user(),$id,AcademicYear::selected('english')); }

    private function filters(Request $request): array
    {
        $request->validate(['q'=>'nullable|string|max:150','kindergarten'=>'nullable|string|max:255','group'=>'nullable|string|max:255','paid'=>'nullable|in:all,paid,unpaid']);
        return ['q'=>trim((string)$request->input('q','')),'kindergarten'=>(string)$request->input('kindergarten',''),'group'=>(string)$request->input('group',''),'paid'=>(string)$request->input('paid','')];
    }

    private function childQuery(Request $request,array $filters)
    {
        $query=EnglishChild::visibleTo($request->user())->forAcademicYear(AcademicYear::selected('english'));
        if($request->user()->role!=='user'){
            foreach(preg_split('/\s+/u',$filters['q'],-1,PREG_SPLIT_NO_EMPTY) as $term){
                $v='%'.mb_strtolower($term).'%';$query->where(fn($q)=>$q->whereRaw('LOWER(name) LIKE ?',[$v])->orWhereRaw('LOWER(surname) LIKE ?',[$v])->orWhereRaw('LOWER(last_name) LIKE ?',[$v]));
            }
            if($filters['kindergarten']!=='')$query->where('kindergarten',$filters['kindergarten']);
            if($filters['group']!=='')$query->where('group',$filters['group']);
            if($filters['paid']==='paid')$query->where('money_to_pay',0);
            if($filters['paid']==='unpaid')$query->where('money_to_pay','>',0);
        }
        return $query;
    }

    private function filterOptions(Request $request): array
    {
        $kgModels=EnglishKindergartens::with('groups')->when($request->user()->role==='teacher',fn($q)=>$q->forTeacher($request->user()->id))->orderBy('name')->get();
        return ['kindergartens'=>$kgModels->pluck('name'),'groups'=>$kgModels->flatMap(fn($kg)=>$kg->groups->pluck('name'))->unique()->values(),'groupsByKindergarten'=>$kgModels->mapWithKeys(fn($kg)=>[$kg->name=>$kg->groups->pluck('name')->values()->all()])];
    }

    public function index(Request $request)
    {
        $filters=$this->filters($request);
        $children=$this->childQuery($request,$filters)->select('english_children.id');
        $payments=EnglishPayment::whereIn('child_id',$children)->where('status','paid')->with(['child','allocations.fee'])->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
        return view('english.payments.index',$filters+$this->filterOptions($request)+['payments'=>$payments,'academicYear'=>AcademicYear::selected('english')]);
    }

    private function reportData(Request $request): array
    {
        $filters=$this->filters($request);
        $academicYear=AcademicYear::selected('english');
        [$academicYearStart,$academicYearEnd]=AcademicYear::range($academicYear);
        $rows=$this->childQuery($request,$filters)->whereHas('monthlyFees')
            ->withSum('monthlyFees as charged_cents','amount_cents')->withSum('monthlyFees as allocated_cents','paid_cents')->withSum('monthlyFees as charged_units','total_units')
            ->orderBy('kindergarten')->orderBy('group')->orderBy('surname')->orderBy('name')->get();
        $rows->each(function($child){
            $child->academic_visit_units=(int)$child->charged_units;
            $child->academic_expected=(int)$child->charged_cents/100;
            $child->academic_paid=(int)$child->allocated_cents/100;
            $child->academic_due=max(0,(int)$child->charged_cents-(int)$child->allocated_cents)/100;
            $child->academic_is_paid=$child->academic_due<=0;
        });
        return $filters+$this->filterOptions($request)+[
            'children'=>$rows,'filters'=>$filters,'academicYear'=>$academicYear,'academicYearStart'=>$academicYearStart,'academicYearEnd'=>$academicYearEnd,
            'totalRecords'=>$rows->count(),'totalExpected'=>$rows->sum('academic_expected'),'totalPaid'=>$rows->sum('academic_paid'),'totalDue'=>$rows->sum('academic_due'),
        ];
    }

    public function report(Request $request)
    {
        $data=$this->reportData($request);
        $page=max(1,(int)$request->input('page',1));$rows=$data['children'];
        $data['children']=new LengthAwarePaginator($rows->forPage($page,15)->values(),$rows->count(),15,$page,['path'=>$request->url(),'query'=>$request->query()]);
        return view('english.payments.report',$data);
    }
    public function exportReportPdf(Request $request)
    { return Pdf::loadView('english.payments.report_pdf',$this->reportData($request))->setPaper('a4','landscape')->stream('payments-reference.pdf'); }

    public function kindergartenHistory(Request $request)
    {
        $request->validate(['kindergarten'=>'nullable|string|max:255']);
        $academicYear=AcademicYear::selected('english');
        [$academicYearStart,$academicYearEnd]=AcademicYear::range($academicYear);
        $kindergartens=EnglishKindergartens::orderBy('name')->pluck('name');
        $selectedKindergarten=(string)$request->input('kindergarten','');$monthsData=[];
        if($selectedKindergarten!=='') {
            $kg=EnglishKindergartens::where('name',$selectedKindergarten)->firstOrFail();
            $months=EnglishMonthlyFee::whereHas('child',fn($q)=>$q->forAcademicYear($academicYear)->where('kindergarten_id',$kg->id))
                ->selectRaw('period, SUM(amount_cents) AS expected, SUM(paid_cents) AS paid')->groupBy('period')->orderBy('period')->get();
            foreach($months as $month)$monthsData[]=['label'=>Carbon::parse($month->period)->locale('bg')->translatedFormat('F Y'),'expected'=>(int)$month->expected/100,'paid'=>(int)$month->paid/100];
        }
        return view('english.payments.kindergarten_history',compact('kindergartens','selectedKindergarten','monthsData','academicYear','academicYearStart','academicYearEnd'));
    }

    public function checkout(Request $request,$childId,StripeGateway $gateway,MonthlyFeeService $fees,PaymentService $payments)
    {
        $child=$this->child($request,(int)$childId);
        $amount=$fees->balanceCents($child);
        $pending=$payments->pendingForCheckout($child,$gateway);
        $demo=$gateway->demoEnabled();$mode=$gateway->mode();
        $available=true;
        try{$gateway->assertReady();}catch(Throwable $e){$available=false;}
        return view('english.payments.checkout',compact('child','amount','pending','demo','mode','available'));
    }

    public function start(Request $request,$childId,StripeGateway $gateway,PaymentService $payments)
    {
        $child=$this->child($request,(int)$childId);
        try {
            $order=$payments->startCheckout($child,$request->user(),$gateway);
            if ($gateway->demoEnabled() || in_array($order->status,['paid','failed'],true)) return redirect()->route('english.payments.result',$order->id);
            return redirect()->away($order->stripe_checkout_url);
        } catch (\Illuminate\Validation\ValidationException $e) { throw $e; }
        catch (Throwable $e) {
            Log::warning('Stripe checkout unavailable.',['type'=>get_class($e)]);
            return back()->withErrors(['payment'=>'Stripe не отговаря или не е конфигуриран. Поръчката и задължението се запазват.']);
        }
    }

    public function callback(Request $request,StripeGateway $gateway,PaymentService $payments)
    {
        try {
            $payments->handleWebhook($request->getContent(),(string)$request->header('Stripe-Signature'),$gateway);
        } catch (\Stripe\Exception\SignatureVerificationException|\UnexpectedValueException $e) {
            return response('Невалиден подпис на платежен резултат.',400);
        } catch (Throwable $e) {
            Log::warning('Stripe webhook not processed.',['type'=>get_class($e)]);
            return response('Плащането не може да бъде обработено в момента.',503);
        }
        return response()->json(['received'=>true]);
    }

    public function result(Request $request,$orderId,StripeGateway $gateway,PaymentService $payments)
    {
        $order=EnglishPaymentOrder::where('user_id',$request->user()->id)->with(['child','payment'])->findOrFail($orderId);
        // A returning browser cannot cause a payment without a verified server-to-server retrieval.
        try { $order=$payments->synchronize($order,$gateway)->load(['child','payment']); }
        catch (Throwable $e) { Log::warning('Stripe status unavailable.',['type'=>get_class($e)]); }
        $demoActive=$gateway->demoEnabled();
        return view('english.payments.result',compact('order','demoActive'));
    }

    public function demoResult(Request $request,$orderId,StripeGateway $gateway,PaymentService $payments)
    {
        $data=$request->validate(['decision'=>'required|in:approve,decline']);
        $order=EnglishPaymentOrder::where('user_id',$request->user()->id)->findOrFail($orderId);
        $payments->completeDemo($order,$request->user(),$data['decision']==='approve',$gateway);
        return redirect()->route('english.payments.result',$order->id);
    }

    public function manualPayment(Request $request,$childId,string $method,PaymentService $payments)
    {
        $child=$this->child($request,(int)$childId);
        $payment=$payments->manual($child,$request->user(),$method);
        return back()->with('success','Регистрирано плащане: '.Money::format($payment->amount).'. Квитанцията е налична в историята.');
    }

    public function receipt(Request $request,$paymentId)
    {
        $payment=EnglishPayment::whereHas('child',fn($q)=>$q->visibleTo($request->user()))->where('status','paid')->with(['child','allocations.fee','order'])->findOrFail($paymentId);
        $height=165+max(0,$payment->allocations->count()-1)*15+($payment->unallocated_cents>0?20:0);
        return Pdf::loadView('english.payments.receipt',compact('payment'))->setPaper([0,0,141.73,$height*2.834645669],'portrait')->stream('receipt-'.$payment->id.'.pdf');
    }

    public function pending()
    {
        $orders=EnglishPaymentOrder::whereIn('status',['pending','review'])->with('child')->latest()->paginate(20);
        $unallocated=EnglishPayment::where('unallocated_cents','>',0)->with('child')->latest()->get();
        return view('english.payments.pending',compact('orders','unallocated'));
    }

    public function check(Request $request,$orderId,StripeGateway $gateway,PaymentService $payments)
    {
        app(\App\Services\AccessService::class)->requireRole($request->user(),'admin');
        $order=EnglishPaymentOrder::findOrFail($orderId);
        if ($order->gateway_mode==='demo') return back()->withErrors(['payment'=>'Демо поръчката се приключва от родителя.']);
        try {
            $result=$payments->synchronize($order,$gateway);
            return back()->with('success','Актуален статус на Stripe поръчката: '.$result->status.'.');
        } catch (Throwable $e) {
            return back()->withErrors(['payment'=>'Няма потвърден резултат от Stripe. Поръчката остава за проверка.']);
        }
    }
}
