<?php
namespace App\Http\Middleware;

use App\Services\AkunService;
use Closure;
use Illuminate\Http\Request;

class HanyaOperator
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(AkunService::operatorDari((int)session('akun_id')), 403, 'Halaman ini hanya untuk operator sekolah.');
        return $next($request);
    }
}
