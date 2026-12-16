<?php

namespace Tests\Feature;

use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GoogleCallbackDiagnosticsTest extends TestCase
{
    public static function failures(): array
    {
        return [
            'rejected OAuth client' => ['invalid_client', ['reason' => 'invalid_client', 'http_status' => 401], true],
            'TLS trust failure' => ['tls_error', ['reason' => 'tls_error', 'curl_errno' => 60], true],
            'outdated MariaDB schema' => ['database_schema', ['reason' => 'database_schema'], false],
        ];
    }

    #[DataProvider('failures')]
    public function test_callback_shares_only_a_safe_failure_reason(string $scenario, array $diagnostic, bool $local): void
    {
        if ($local) {
            $this->app->instance('env', 'local');
        }

        config([
            'services.google.client_id' => 'fixture-client',
            'services.google.client_secret' => 'fixture-client-secret',
            'services.google.redirect_uri' => 'http://localhost/english/auth/google/callback',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'oauth2.googleapis.com/token' => match ($scenario) {
                'invalid_client' => Http::response([
                    'error' => 'invalid_client',
                    'error_description' => 'fixture-private-provider-response',
                ], 401),
                'tls_error' => static fn () => throw new RequestException(
                    'fixture-private-transport-context',
                    new Request('POST', 'https://oauth2.googleapis.com/token', [], 'code=fixture-code'),
                    null,
                    null,
                    ['errno' => 60],
                ),
                default => Http::response(['access_token' => 'fixture-access-token']),
            },
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'fixture-subject',
                'email' => 'parent@example.test',
                'email_verified' => true,
            ]),
        ]);

        if ($scenario === 'database_schema') {
            $databaseFailure = new PDOException('fixture-private-database-context');
            $databaseFailure->errorInfo = ['42S22', 1054, 'Unknown column'];
            DB::shouldReceive('transaction')->once()->andThrow(new QueryException(
                'mariadb',
                'select * from english_users where google_subject = ?',
                ['fixture-subject'],
                $databaseFailure,
            ));
        }

        Log::shouldReceive('warning')->once()->with('Google sign-in failed.', $diagnostic);
        $this->get(route('english.google.start'))->assertRedirect();
        $flow = session('google_oauth');
        $message = 'Входът с Google не беше завършен. Можете да влезете с имейл и парола.';
        if ($local) {
            $message .= ' Диагностика: '.$diagnostic['reason'].'.';
        }

        $this->get(route('english.google.callback', ['state' => $flow['state'], 'code' => 'fixture-code']))
            ->assertRedirect(route('english.login'))
            ->assertSessionHasErrors(['google' => $message]);
        $this->assertGuest('english');
        $this->assertNull(session('google_oauth'));
    }
}
