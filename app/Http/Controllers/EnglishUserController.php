<?php
namespace App\Http\Controllers;

use App\Models\{EnglishUser,EnglishChild,EnglishKindergartens,EnglishVisit,EnglishEnrollmentRequest,EnglishVisitDeletionRequest};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Validation\{Rule,ValidationException};

class EnglishUserController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q'=>'nullable|string|max:150']);
        $q=trim((string)$request->input('q',''));
        $query=EnglishUser::with('kindergartens');
        foreach(preg_split('/\s+/u',$q,-1,PREG_SPLIT_NO_EMPTY) as $term) {
            $v='%'.mb_strtolower($term).'%';
            $query->where(fn($sub)=>$sub->whereRaw('LOWER(name) LIKE ?',[$v])->orWhereRaw('LOWER(surname) LIKE ?',[$v])->orWhereRaw('LOWER(last_name) LIKE ?',[$v])->orWhereRaw('LOWER(email) LIKE ?',[$v]));
        }
        $users=$query->orderBy('surname')->orderBy('name')->paginate(15)->withQueryString();
        return view('english.users.index',compact('users','q'));
    }

    public function create()
    { $kindergartens=EnglishKindergartens::orderBy('name')->get();return view('english.users.create',compact('kindergartens')); }

    public function store(Request $request,\App\Services\UserService $service)
    {
        $service->store($request->user(),$request->all());
        return redirect()->route('english.users.index')->with('success','Потребителят е създаден.');
    }

    public function role($id)
    {
        $users=EnglishUser::findOrFail($id);
        $kindergartens=EnglishKindergartens::orderBy('name')->get();
        $assignedKindergartenIds=$users->kindergartens()->pluck('english_kindergartens.id')->map(fn($v)=>(int)$v)->all();
        return view('english.users.edit',compact('users','kindergartens','assignedKindergartenIds'));
    }

    public function roleUpdate(Request $request,$id,\App\Services\UserService $service)
    {
        $service->roleUpdate($request->user(),(int)$id,$request->all());
        return redirect()->route('english.users.index')->with('success','Ролята и назначенията са обновени.');
    }

    public function destroy(Request $request,$id,\App\Services\UserService $service)
    {
        $service->destroy($request->user(),(int)$id);
        return redirect()->route('english.users.index')->with('success','Потребителят е изтрит.');
    }

    public function setting()
    { $user=auth()->user();return view('english.users.settings',compact('user')); }

    public function update(Request $request,\App\Services\UserService $service)
    {
        $service->update($request->user(),$request->all());
        return redirect()->route('english.home')->with('success','Профилът е обновен.');
    }
}
