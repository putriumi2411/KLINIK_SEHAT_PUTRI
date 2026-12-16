<?php
namespace App\Http\Middleware;
use Closure;
class Role {
  public function handle($request, Closure $next, string ...$roles) {
    abort_unless(in_array($request->user()->role, $roles), 403, 'Anda tidak punya akses ke halaman ini.');
    return $next($request);
  }
}
