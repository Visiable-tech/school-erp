<?php
namespace App\Http\Middleware;
use Closure;
use App\Support\InventoryAccess;
class InventoryPermission {
 public function handle($request, Closure $next, string $page, string $action='view') {
  $arg=match($page){'master'=>$request->route('kind'),'stock'=>$request->route('type'),default=>null};
  abort_unless(InventoryAccess::page($page,$arg,$action==='create'),403);
  return $next($request);
 }
}
