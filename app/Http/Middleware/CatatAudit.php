<?php
namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;

/** Mencatat perubahan data yang berhasil (POST) ke riwayat perubahan. */
class CatatAudit
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) return $res;
        $label = Audit::label($request->path());
        if (!$label) return $res;
        $e = $request->session()->get('errors');
        if ($res->getStatusCode() >= 400 || ($e && method_exists($e, 'any') && $e->any())) return $res;
        $target = (int) session('kelola_akun_id');
        Audit::catat($label, '/' . trim($request->path(), '/') . ($target ? ' · data akun #' . $target : '') . ' · kelas ' . kls());
        return $res;
    }
}
