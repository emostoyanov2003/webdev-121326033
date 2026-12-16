<?php
namespace App\Services;

use App\Models\EnglishUser;
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class GoogleLoginService
{
    public function configured():bool
    {return filled(config('services.google.client_id'))&&filled(config('services.google.client_secret'));}

    private function redirectUri():string
    {return config('services.google.redirect_uri')?:route('english.google.callback');}

    public function authorizationUrl(string $state,string $verifier):string
    {
        if(!$this->configured()) throw ValidationException::withMessages(['google'=>'Входът с Google още не е конфигуриран.']);
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id'=>config('services.google.client_id'),'redirect_uri'=>$this->redirectUri(),
            'scope'=>'openid email profile','response_type'=>'code','state'=>$state,'access_type'=>'online',
            'prompt'=>'select_account','code_challenge'=>rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='),
            'code_challenge_method'=>'S256',
        ],'','&',PHP_QUERY_RFC3986);
    }

    /** Server-to-server code exchange; the browser never supplies an email or identity claim. */
    public function identity(string $code,string $verifier):array
    {
        if(!$this->configured())throw ValidationException::withMessages(['google'=>'Google входът не е достъпен.']);
        $token=Http::asForm()->connectTimeout(4)->timeout(10)->withOptions(['allow_redirects'=>false])
            ->post('https://oauth2.googleapis.com/token',[
                'code'=>$code,'client_id'=>config('services.google.client_id'),'client_secret'=>config('services.google.client_secret'),
                'redirect_uri'=>$this->redirectUri(),'grant_type'=>'authorization_code','code_verifier'=>$verifier,
            ])->throw()->json('access_token');
        if(!is_string($token)||$token==='')throw ValidationException::withMessages(['google'=>'Google не върна валидна сесия.']);
        // Google userinfo over TLS, using the access token from this exact authorization flow.
        return Http::withToken($token)->acceptJson()->connectTimeout(4)->timeout(10)->withOptions(['allow_redirects'=>false])
            ->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
    }

    public function account(array $identity):EnglishUser
    {
        $subject=$identity['sub']??null;$verified=$identity['email_verified']??false;
        $email=is_string($identity['email']??null)?mb_strtolower(trim($identity['email'])):'';
        if(!is_string($subject)||$subject===''||strlen($subject)>255||$verified!==true||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>255)
            throw ValidationException::withMessages(['google'=>'Необходим е потвърден имейл адрес от Google.']);
        return DB::transaction(function()use($subject,$email,$identity){
            $linked=EnglishUser::where('google_subject',$subject)->lockForUpdate()->first();
            if($linked)return $linked;
            $existing=EnglishUser::whereRaw('LOWER(email) = ?',[$email])->lockForUpdate()->first();
            if($existing){
                if($existing->google_subject!==null)throw ValidationException::withMessages(['google'=>'Този адрес вече е свързан с друг Google профил.']);
                // Google is authoritative for Gmail and Workspace accounts. For an external
                // mailbox require confirmation of the local account, rather than silently linking.
                if(!str_ends_with($email,'@gmail.com')&&empty($identity['hd'])&&$existing->email_verified_at===null)
                    throw ValidationException::withMessages(['google'=>'За този външен имейл първо потвърдете собствеността на локалния профил.']);
                $existing->update(['google_subject'=>$subject,'email_verified_at'=>now()]);
                return $existing;
            }
            return EnglishUser::create([
                'name'=>mb_substr((string)($identity['given_name']??'Google'),0,150)?:'Google',
                'surname'=>'—','last_name'=>mb_substr((string)($identity['family_name']??'Потребител'),0,150)?:'Потребител',
                'email'=>$email,'phone'=>'','role'=>'user','password'=>Str::random(64),
                'google_subject'=>$subject,'email_verified_at'=>now(),
            ]);
        },3);
    }
}
