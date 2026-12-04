<?php
namespace App\Http\Middleware;
use Closure;
use App\Support\SystemAccess;
class SystemPermission {
 public function handle($request, Closure $next, string $permission) {
  abort_unless(SystemAccess::allows($permission),403);
  return $next($request);
 }
}
