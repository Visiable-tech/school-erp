<?php
namespace App\Http\Middleware;
use App\Support\TeacherAccess;
use Closure;
use Illuminate\Http\Request;
class TeacherPermission {
 public function handle(Request $request,Closure $next,string $permission){
  abort_unless(TeacherAccess::allows($permission,$request->user()),403);
  if($permission==='teacher-notice.create' && $request->isMethod('post') && $request->input('action')==='publish') abort_unless(TeacherAccess::allows('teacher-notice.publish',$request->user()),403);
  return $next($request);
 }
}
