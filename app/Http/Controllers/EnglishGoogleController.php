<?php
namespace App\Http\Controllers;
use App\Services\GoogleLoginService;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException as GuzzleRequestException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Throwable;

class EnglishGoogleController extends Controller
{
    public function start(Request $request,GoogleLoginService $google)
    {
        $state=Str::random(64);$verifier=Str::random(64);
        $request->session()->put('google_oauth',['state'=>$state,'verifier'=>$verifier,'expires'=>now()->addMinutes(10)->timestamp]);
        try{return redirect()->away($google->authorizationUrl($state,$verifier));}
        catch(Throwable $e){return redirect()->route('english.login')->withErrors(['google'=>'Входът с Google не е конфигуриран.']);}
    }
    public function callback(Request $request, GoogleLoginService $google): RedirectResponse
    {
        $flow = $request->session()->pull('google_oauth');
        $state = $request->query('state');
        $code = $request->query('code');
        if (
            !is_array($flow) || !is_string($state) || !is_string($code) || $code === ''
            || ($flow['expires'] ?? 0) < now()->timestamp || !hash_equals((string) $flow['state'], $state)
        ) {
            return redirect()->route('english.login')
                ->withErrors(['google' => 'Входът с Google е отказан или сесията е изтекла.']);
        }

        try {
            $user = $google->account($google->identity($code, $flow['verifier']));
        } catch (ValidationException $exception) {
            return redirect()->route('english.login')->withErrors($exception->errors());
        } catch (Throwable $exception) {
            $diagnostic = $this->failureDetails($exception);
            Log::warning('Google sign-in failed.', $diagnostic);

            $message = 'Входът с Google не беше завършен. Можете да влезете с имейл и парола.';
            if (app()->isLocal()) {
                $message .= ' Диагностика: '.$diagnostic['reason'].'.';
            }

            return redirect()->route('english.login')->withErrors(['google' => $message]);
        }

        Auth::guard('english')->login($user);
        $request->session()->regenerate();

        return redirect()->route($user->phone === '' ? 'english.settings.index' : 'english.home')
            ->with('success', 'Успешен вход с Google.');
    }

    private function failureDetails(Throwable $exception): array
    {
        // Keep OAuth payloads, database messages and credential-bearing exceptions out of the log.
        if ($exception instanceof RequestException) {
            $providerCode = $exception->response->json('error');
            $reason = match ($providerCode) {
                'invalid_client', 'unauthorized_client', 'invalid_grant', 'redirect_uri_mismatch' => $providerCode,
                default => 'google_http_error',
            };

            return ['reason' => $reason, 'http_status' => $exception->response->status()];
        }

        if ($exception instanceof ConnectionException) {
            $cause = $exception->getPrevious();
            $curlCode = $cause instanceof ConnectException || $cause instanceof GuzzleRequestException
                ? ($cause->getHandlerContext()['errno'] ?? null)
                : null;
            $reason = match ($curlCode) {
                35, 51, 58, 60, 77, 83, 90, 91 => 'tls_error',
                5, 6 => 'dns_error',
                28 => 'timeout',
                default => 'network_error',
            };

            return ['reason' => $reason, 'curl_errno' => $curlCode];
        }

        if ($exception instanceof PDOException) {
            $sqlState = $exception->errorInfo[0] ?? $exception->getCode();
            $reason = match ($sqlState) {
                '42S02', '42S22' => 'database_schema',
                default => 'database_error',
            };

            return ['reason' => $reason];
        }

        return ['reason' => 'internal_error', 'exception_type' => $exception::class];
    }
}
