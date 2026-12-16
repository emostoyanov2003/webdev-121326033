<?php
namespace App\Http\Controllers;

use App\Models\{EnglishKindergartens,EnglishChild,EnglishUser};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};

class EnglishKindergartensController extends Controller
{
    public function index()
    {
        $kindergartens=EnglishKindergartens::with(['teachers','groups'])->orderBy('name')->paginate(15);
        return view('english.kindergartens.index',compact('kindergartens'));
    }

    public function create()
    {
        $teachers=EnglishUser::where('role','teacher')->orderBy('surname')->orderBy('name')->get();
        return view('english.kindergartens.create',compact('teachers'));
    }

    public function store(Request $request,\App\Services\KindergartenService $service)
    {
        $service->store($request->user(),$request->all());
        return redirect()->route('english.kindergartens.index')->with('success','Детската градина е добавена.');
    }

    public function edit($id)
    {
        $kindergartens=EnglishKindergartens::with(['groups','teachers'])->findOrFail($id);
        $teachers=EnglishUser::where('role','teacher')->orderBy('surname')->orderBy('name')->get();
        $selectedTeacherIds=$kindergartens->teachers->pluck('id')->map(fn($v)=>(int)$v)->all();
        return view('english.kindergartens.edit',compact('kindergartens','teachers','selectedTeacherIds'));
    }

    public function update(Request $request,$id,\App\Services\KindergartenService $service)
    {
        $service->update($request->user(),(int)$id,$request->all());
        return redirect()->route('english.kindergartens.index')->with('success','Данните са обновени.');
    }
    public function destroy($id,\App\Services\KindergartenService $service)
    {
        $service->destroy(auth()->user(),(int)$id);
        return redirect()->route('english.kindergartens.index')->with('success','Детската градина е изтрита.');
    }
}
