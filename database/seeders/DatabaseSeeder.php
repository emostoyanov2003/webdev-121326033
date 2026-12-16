<?php
namespace Database\Seeders;
use App\Models\{EnglishUser,EnglishKindergartens,EnglishChild,EnglishEnrollmentRequest};
use App\Services\{MonthlyFeeService,PaymentService};
use App\Support\AcademicYear;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if(!config('course.demo')||!app()->environment(['local','testing'])) {
            $this->command?->warn('Демонстрационните профили са изключени.');return;
        }
        $password=(string)config('course.demo_password');
        if(strlen($password)<12) throw new \RuntimeException('Set a local DEMO_PASSWORD of at least 12 characters, or use the installer.');
        $account=function(string $email,string $name,string $role)use($password): EnglishUser {
            return EnglishUser::firstOrCreate(['email'=>$email],['name'=>$name,'surname'=>'Демо','last_name'=>'Тестов','phone'=>'0000000000','password'=>$password,'role'=>$role,'terms_accepted_at'=>now()]);
        };
        $admin=$account('admin@example.test','Администратор','admin');
        $teacher=$account('teacher@example.test','Преподавател','teacher');
        $teacher2=$account('teacher2@example.test','Преподавател 2','teacher');
        $sharedTeacher=$account('teacher.shared@example.test','Преподавател общ','teacher');
        $parent=$account('parent@example.test','Родител','user');
        $parent2=$account('parent2@example.test','Родител 2','user');
        $kg=EnglishKindergartens::firstOrCreate(['name'=>'ДГ „Демо 1“']);
        $kg2=EnglishKindergartens::firstOrCreate(['name'=>'ДГ „Демо 2“']);
        $kg->teachers()->syncWithoutDetaching([$teacher->id,$sharedTeacher->id]);$kg2->teachers()->syncWithoutDetaching([$teacher2->id,$sharedTeacher->id]);
        $kg->groups()->firstOrCreate(['name'=>'III-та група'],['tax'=>'5.00','sort_order'=>1]);
        $kg->groups()->firstOrCreate(['name'=>'IV-та група'],['tax'=>'6.00','sort_order'=>2]);
        $kg2->groups()->firstOrCreate(['name'=>'II-ра група'],['tax'=>'4.50','sort_order'=>1]);
        $period=Carbon::parse(MonthlyFeeService::previousPeriod(),'Europe/Sofia');
        $firstDate=$period->copy()->addDays($period->month===9?14:0);
        $year=AcademicYear::labelForDate($firstDate);
        $makeChild=function($name,$owner,$garden,$group,$discount)use($year) {
            return EnglishChild::firstOrCreate(['user_id'=>$owner->id,'academic_year'=>$year,'name'=>$name,'surname'=>'Демо','last_name'=>'Тестов'],[
                'kindergarten'=>$garden->name,'group'=>$group,'parent_name'=>$owner->name,'parent_surname'=>$owner->surname,'parent_last_name'=>$owner->last_name,
                'phone'=>$owner->phone,'email'=>$owner->email,'discount'=>$discount,'money_to_pay'=>0,'status'=>0,
            ]);
        };
        $a=$makeChild('Алекс',$parent,$kg,'III-та група',10);
        $b=$makeChild('Мила',$parent,$kg,'IV-та група',0);
        $c=$makeChild('Ники',$parent2,$kg2,'II-ра група',0);
        foreach([[$a,$teacher,6,2],[$b,$teacher,3,1],[$c,$teacher2,4,1]] as [$child,$instructor,$standard,$double]) {
            for($i=0;$i<$standard+$double;$i++){
                $type=$i<$standard?'standard':'double';
                $child->visits()->firstOrCreate(['date'=>$firstDate->copy()->addDays($i)->toDateString()],['present'=>true,'visit_type'=>$type,'visit_units'=>$type==='double'?2:1,'teacher_id'=>$instructor->id]);
            }
        }
        $service=app(MonthlyFeeService::class);
        foreach([$a,$b,$c] as $child)$service->chargeChild($child->id,$period->toDateString());
        if($service->balanceCents($b->fresh())>0 && !$b->paymentOrders()->whereIn('status',['pending','review'])->exists())
            app(PaymentService::class)->manual($b->fresh(),$admin,'cash');
        $activeYear=AcademicYear::defaultLabel();
        EnglishEnrollmentRequest::firstOrCreate(['user_id'=>$parent->id,'name'=>'Дете за записване','surname'=>'Демо','last_name'=>'Тестов','academic_year'=>$activeYear],[
            'requested_kindergarten'=>$kg->name,'group'=>'III-та група','parent_name'=>$parent->name,'parent_surname'=>$parent->surname,'parent_last_name'=>$parent->last_name,
            'phone'=>$parent->phone,'email'=>$parent->email,'status'=>'pending',
        ]);
        // If the demo is installed during the September boundary, also provide
        // a current-year roster to demonstrate the teacher's attendance module.
        if($activeYear!==$year) {
            EnglishChild::firstOrCreate(['user_id'=>$parent->id,'academic_year'=>$activeYear,'name'=>'Алекс','surname'=>'Демо','last_name'=>'Тестов'],[
                'kindergarten'=>$kg->name,'group'=>'III-та група','parent_name'=>$parent->name,'parent_surname'=>$parent->surname,'parent_last_name'=>$parent->last_name,
                'phone'=>$parent->phone,'email'=>$parent->email,'discount'=>10,'status'=>0,'money_to_pay'=>0,
            ]);
        }
    }
}
