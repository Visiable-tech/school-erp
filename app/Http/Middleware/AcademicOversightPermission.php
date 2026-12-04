<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Support\AcademicOversightAccess as Access;
class AcademicOversightPermission {
 public function handle(Request $request, Closure $next,string $key){
  $user=$request->user();
  if($key==='analytics') $key=$user->hasAnyRole(['Principal','Super Admin'])?'principal-analytics.view':'academic-coordinator-dashboard.view';
  abort_unless(Access::allows($user,$key),403);
  return $next($request);
 }
}
