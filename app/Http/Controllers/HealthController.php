<?php
namespace App\Http\Controllers;
use App\Services\McpDataReader;
use Illuminate\Support\Facades\DB;
use Throwable;
class HealthController extends Controller
{
    public function __invoke(McpDataReader $mcp)
    {
        try {
            $mcp->read(function (): string {
                DB::select('SELECT 1');
                return 'ok';
            });

            return response()->json(['status' => 'ok']);
        } catch (Throwable) {
            return response()->json(['status' => 'unavailable'], 503);
        }
    }
}
