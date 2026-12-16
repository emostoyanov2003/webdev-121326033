<?php
namespace App\Http\Controllers;
use App\Services\ApiSessionService;
use App\Support\AcademicYear;
use Illuminate\Http\Request;

class EnglishApiSessionController extends Controller
{
    public function demonstration()
    {
        return response()->view('english.users.mcp_demo', ['academicYear' => AcademicYear::selected('english')])
            ->header('Cache-Control', 'private, no-store');
    }

    public function issueDemo(Request $request, ApiSessionService $sessions)
    {
        $token = $sessions->issue($request->user(), $request->session()->getId(), demonstration: true);

        return response()->json(['token' => $token], 201)->header('Cache-Control', 'private, no-store');
    }

    public function revokeDemo(Request $request, ApiSessionService $sessions)
    {
        $sessions->revoke($request->user(), $request->session()->getId(), demonstration: true);

        return response()->json(['status' => 'revoked'])->header('Cache-Control', 'private, no-store');
    }

    public function issue(Request $request,ApiSessionService $sessions)
    {
        $token=$sessions->issue($request->user(),$request->session()->getId());
        return response()->view('english.users.mcp_token',['token'=>$token])->header('Cache-Control','private, no-store');
    }
    public function revoke(Request $request,ApiSessionService $sessions)
    {
        $sessions->revoke($request->user(),$request->session()->getId());
        return back()->with('success','MCP сесията е прекратена.');
    }
}
