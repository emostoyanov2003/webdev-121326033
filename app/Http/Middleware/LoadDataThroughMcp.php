<?php

namespace App\Http\Middleware;

use App\Services\McpDataReader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Symfony\Component\HttpFoundation\Response;

final class LoadDataThroughMcp
{
    public function __construct(private McpDataReader $mcp) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isMethodCacheable() && !$request->routeIs('english.fees.explain')) {
            return $next($request);
        }

        $response = null;
        $body = $this->mcp->read(function () use ($next, $request, &$response): string {
            $response = $next($request);
            $content = $response->getContent();
            abort_if($content === false, 503, 'Документът не може да бъде зареден през MCP.');

            return $content;
        });

        $original = $response instanceof LaravelResponse ? $response->getOriginalContent() : null;
        $response->setContent($body);
        if ($response instanceof LaravelResponse) {
            $response->original = $original;
        }
        $response->headers->set('X-Data-Transport', 'MCP');

        return $response;
    }
}
