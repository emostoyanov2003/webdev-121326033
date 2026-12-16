<?php
namespace App\Http\Controllers;

use App\Services\{CourseRecordsService,EnrollmentService,ChildService};
use App\Support\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CourseApiController extends Controller
{
    public function __construct(private CourseRecordsService $records){}
    private function year(Request $request):string
    {
        $year=$request->input('academic_year',AcademicYear::selected('english'));
        if(!is_string($year)||!AcademicYear::isValidLabel($year))
            throw ValidationException::withMessages(['academic_year'=>'Изберете валидна учебна година.']);
        return $year;
    }
    public function lectures(\App\Services\CourseLearningService $learning){return response()->json(['data'=>$learning->lectures()]);}
    public function lecture(int $number,\App\Services\CourseLearningService $learning)
    {
        $lecture=$learning->find($number);
        return $lecture?response()->json(['data'=>$lecture]):response()->json(['message'=>'Няма такава лекция.'],404);
    }
    public function me(Request $r){return response()->json(['id'=>$r->user()->id,'role'=>$r->user()->role,'academic_year'=>$this->year($r)]);}
    public function children(Request $r){return response()->json(['data'=>$this->records->children($r->user(),$this->year($r))]);}
    public function visits(Request $r,int $id){return response()->json(['data'=>$this->records->visits($r->user(),$id,$this->year($r))]);}
    public function fees(Request $r,int $id){return response()->json(['data'=>$this->records->feeData($r->user(),$id,$this->year($r))]);}
    public function payments(Request $r){return response()->json(['data'=>$this->records->payments($r->user(),$this->year($r))]);}
    public function applications(Request $r){return response()->json(['data'=>$this->records->applications($r->user(),$this->year($r))]);}
    public function explanation(Request $r,int $id){return response()->json($this->records->explain($r->user(),$id,$this->year($r)));}
    public function createApplication(Request $r,EnrollmentService $service)
    {
        $a=$service->submit($r->user(),$this->year($r),$r->all());
        return response()->json(['id'=>$a->id,'message'=>'Заявката е изпратена и очаква одобрение.'],201);
    }
    public function cancelApplication(Request $r,int $id,EnrollmentService $service)
    {
        $service->cancel($r->user(),$id,$this->year($r));
        return response()->json(['message'=>'Заявката е отменена.']);
    }
    public function updateChild(Request $r,int $id,ChildService $service)
    {
        $child=$service->update($r->user(),$id,$this->year($r),$r->all());
        return response()->json(['id'=>$child->id,'message'=>'Данните са обновени.']);
    }
}
