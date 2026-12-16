<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health:'/up')
    ->withMiddleware(function (Middleware $middleware): void {
        if(env('TRUSTED_PROXIES'))$middleware->trustProxies(at:env('TRUSTED_PROXIES')==='*'?'*':explode(',',env('TRUSTED_PROXIES')));
        $middleware->alias(['role'=>\App\Http\Middleware\RoleMiddleware::class]);
        $middleware->redirectGuestsTo(fn(Request $r)=>route('english.login'));
        $middleware->redirectUsersTo(fn(Request $r)=>route('english.home'));
        // The real gateway posts a signed result without a browser CSRF token.
        // All normal actions, including the local demo payment, retain CSRF protection.
        $middleware->validateCsrfTokens(except:['english/stripe/webhook','system1/stripe/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn(Request $request,\Throwable $e)=>$request->is('api/v1/*')||$request->expectsJson());
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e,Request $request) {
            if(!$request->is('api/v1/*'))return null;
            $status=$e->getStatusCode();
            return response()->json(['message'=>match($status){403=>'Нямате необходимите права.',404=>'Търсената информация не е намерена.',429=>'Твърде много заявки. Опитайте след малко.',default=>'Заявката не може да бъде изпълнена.'}],$status);
        });
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) return response()->json(['message'=>'Сесията е изтекла. Влезте отново.'],419);
            return redirect()->route('english.login')->with('error','Сесията е изтекла. Моля, влезте отново.');
        });
    })->create();
