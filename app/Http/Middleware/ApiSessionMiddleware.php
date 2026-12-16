<?php
namespace App\Http\Middleware;
use App\Services\ApiSessionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiSessionMiddleware
{
    public function handle(Request $request,Closure $next)
    {
        if($request->headers->has('Authorization')){
            // The external MCP bridge is deliberately read-only and cannot have an admin principal.
            if(!$request->isMethodSafe())return response()->json(['message'=>'Сесийният токен позволява само четене.'],403);
            $actor=app(ApiSessionService::class)->resolve($request->bearerToken());
            if(!$actor)return response()->json(['message'=>'Сесийният токен е невалиден или изтекъл.'],401);
            Auth::guard('english')->setUser($actor);
            $request->setUserResolver(fn()=>$actor);
        }elseif(!Auth::guard('english')->check()){
            return response()->json(['message'=>'Моля, влезте в системата.'],401);
        }
        $response=$next($request);
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
