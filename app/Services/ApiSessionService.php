<?php
namespace App\Services;
use App\Models\{EnglishApiSession,EnglishUser};
use Illuminate\Support\Facades\DB;

final class ApiSessionService
{
    public function issue(EnglishUser $actor, string $browserSession, bool $demonstration = false): string
    {
        return DB::transaction(function () use ($actor, $browserSession, $demonstration) {
            $current = EnglishUser::query()->lockForUpdate()->findOrFail($actor->id);
            app(AccessService::class)->requireRole($current, 'user', 'teacher');
            $this->revoke($current, $browserSession, $demonstration);

            $value = bin2hex(random_bytes(32));
            EnglishApiSession::create([
                'user_id' => $current->id,
                'token_hash' => hash('sha256', $value),
                'browser_session' => $this->sessionKey($browserSession, $demonstration),
                'expires_at' => now()->addMinutes(120),
            ]);
            return $value;
        }, 3);
    }
    public function resolve(?string $token):?EnglishUser
    {
        if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
        $record=EnglishApiSession::with('user')->where('token_hash',hash('sha256',$token))->where('expires_at','>',now())->first();
        return $record&&in_array($record->user?->role,['teacher','user'],true)?$record->user:null;
    }
    public function revoke(EnglishUser $actor, string $browserSession, bool $demonstration = false): void
    {
        EnglishApiSession::where('user_id', $actor->id)
            ->where('browser_session', $this->sessionKey($browserSession, $demonstration))
            ->delete();
    }

    public function revokeBrowserSessions(EnglishUser $actor, string $browserSession): void
    {
        EnglishApiSession::where('user_id', $actor->id)
            ->whereIn('browser_session', [$browserSession, $this->sessionKey($browserSession, true)])
            ->delete();
    }

    private function sessionKey(string $browserSession, bool $demonstration): string
    {
        return $demonstration ? 'mcp-demo:'.$browserSession : $browserSession;
    }
}
