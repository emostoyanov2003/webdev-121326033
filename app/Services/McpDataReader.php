<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Log;
use JsonException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Process\Exception\ExceptionInterface as ProcessException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

final class McpDataReader
{
    private const PROTOCOL_VERSION = '2025-11-25';

    /**
     * Run the read requested by MCP in the already authenticated Laravel request.
     * The subprocess answers through stdio, so it can also work with a single PHP worker.
     */
    public function read(Closure $load): string
    {
        $input = new InputStream();
        $input->write($this->line([
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => self::PROTOCOL_VERSION,
                'capabilities' => ['experimental' => ['laravel/read' => (object) []]],
                'clientInfo' => ['name' => 'english-fees-laravel', 'version' => '1.0.0'],
            ],
        ]));

        $process = null;
        $buffer = '';
        $stage = 'initialize';
        $body = null;

        try {
            $process = new Process([
                config('course.mcp_node_binary') ?: 'node',
                base_path('mcp-server/server.js'),
                '--laravel-read',
            ], base_path(), $this->processEnvironment(), $input);

            $status = $process->run(function (string $type, string $chunk) use (
                $input, $load, &$buffer, &$stage, &$body
            ): void {
                if ($type !== Process::OUT) {
                    return;
                }

                $buffer .= $chunk;
                while (($end = strpos($buffer, "\n")) !== false) {
                    $message = json_decode(substr($buffer, 0, $end), true, flags: JSON_THROW_ON_ERROR);
                    $buffer = substr($buffer, $end + 1);
                    if (!is_array($message) || ($message['jsonrpc'] ?? null) !== '2.0') {
                        throw $this->unavailable('invalid_message');
                    }

                    if ($stage === 'initialize' && ($message['id'] ?? null) === 1
                        && ($message['result']['protocolVersion'] ?? null) === self::PROTOCOL_VERSION) {
                        $input->write($this->line(['method' => 'notifications/initialized']));
                        $input->write($this->line([
                            'id' => 2,
                            'method' => 'tools/call',
                            'params' => ['name' => 'read_application_data', 'arguments' => (object) []],
                        ]));
                        $stage = 'load';
                    } elseif ($stage === 'load' && ($message['method'] ?? null) === 'laravel/read'
                        && ($message['id'] ?? null) === 'laravel-read') {
                        // Base64 preserves binary receipts and UTF-8 bytes over line-delimited JSON.
                        $input->write($this->line([
                            'id' => 'laravel-read',
                            'result' => ['body' => base64_encode($load())],
                        ]));
                        $stage = 'result';
                    } elseif ($stage === 'result' && ($message['id'] ?? null) === 2
                        && ($message['result']['isError'] ?? true) === false) {
                        $text = $message['result']['content'][0]['text'] ?? null;
                        if (!is_string($text)) {
                            throw $this->unavailable('invalid_result');
                        }
                        $content = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
                        $encoded = $content['body'] ?? null;
                        $body = is_string($encoded) ? base64_decode($encoded, true) : false;
                        $stage = 'complete';
                        $input->close();
                    } else {
                        throw $this->unavailable('unexpected_message');
                    }
                }
            });

            if ($status !== 0 || !is_string($body) || trim($buffer) !== '') {
                throw $this->unavailable('incomplete_read');
            }

            return $body;
        } catch (ProcessException|JsonException $exception) {
            throw $this->unavailable($exception::class);
        } finally {
            $input->close();
            $process?->stop(0);
        }
    }

    private function line(array $message): string
    {
        return json_encode(['jsonrpc' => '2.0'] + $message, JSON_THROW_ON_ERROR)."\n";
    }

    private function processEnvironment(): array
    {
        $allowed = ['path', 'systemroot', 'systemdrive', 'windir', 'comspec', 'pathext', 'temp', 'tmp', 'tmpdir', 'lang', 'lc_all'];
        $environment = [];
        foreach ($_ENV + getenv() + $_SERVER as $key => $value) {
            $environment[$key] = is_string($value) && in_array(strtolower($key), $allowed, true) ? $value : false;
        }
        return $environment;
    }

    private function unavailable(string $reason): HttpException
    {
        Log::warning('MCP data read unavailable.', ['reason' => $reason]);

        return new HttpException(503, 'Зареждането на данните през MCP временно е недостъпно.');
    }
}
