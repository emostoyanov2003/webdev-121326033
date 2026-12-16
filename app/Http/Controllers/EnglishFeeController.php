<?php
namespace App\Http\Controllers;

use App\Models\{EnglishChild,EnglishMonthlyFee};
use App\Services\{FeeExplanationService,CourseRecordsService};
use App\Support\AcademicYear;
use Illuminate\Http\Request;

class EnglishFeeController extends Controller
{
    public function index(Request $request,$childId,FeeExplanationService $explanations)
    {
        $records=app(CourseRecordsService::class);
        $child=$records->child($request->user(),(int)$childId,AcademicYear::selected('english'));
        $fees=$records->monthlyFees($request->user(),(int)$childId,AcademicYear::selected('english'));
        $fallbacks=$fees->mapWithKeys(fn($fee)=>[$fee->id=>$explanations->fallback($fee)]);
        return view('english.fees.index',compact('child','fees','fallbacks'));
    }

    public function explain(Request $request,$feeId,FeeExplanationService $service)
    {
        return response()->json(app(CourseRecordsService::class)->explain($request->user(),(int)$feeId,AcademicYear::selected('english')))->header('Cache-Control','private, no-store');
    }
}
