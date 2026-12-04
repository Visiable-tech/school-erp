<?php
namespace App\Http\Middleware;
use App\Support\TeacherAccess;
use Closure;
use Illuminate\Http\Request;
class TeacherApiPermission {
 public function handle(Request $r,Closure $next){
  $action=$r->route()->getActionName();
  [$controller,$method]=explode('@',$action,2);
  $controller=class_basename($controller);
  $read=$r->isMethod('get');
  $key=null;
  if($controller==='PortalController'){
   $key=match($method){
    'logout','password'=>null,'profile'=>'profile.view','dashboard'=>'dashboard.view','classes','roster'=>'students.view','attendance'=>'attendance.view','saveAttendance'=>'attendance.save','period'=>$read?'period-attendance.view':'period-attendance.save','marks'=>$read?'marks.view':'marks.save','payslips'=>'own-payslips.view','send'=>'messages.send',
    'resource'=>$this->resource($r),'feed'=>$this->feed($r),default=>abort(403)};
  } elseif($controller==='ClassworkController'){
   $key=match($method){'assignments','index','show'=>'classwork.view','store'=>'classwork.create','update'=>'classwork.edit',default=>abort(403)};
  } elseif($controller==='NoticeController'){
   $key=match($method){'index','show','download'=>'notice.view','options','recipients','store'=>'notice.create','publish'=>'notice.publish','withdraw'=>'notice.withdraw',default=>abort(403)};
  } elseif($controller==='StudentAttendanceController'){
   $key=match($method){'classes','sections','students'=>'attendance.view','store'=>'attendance.save',default=>abort(403)};
  } else abort(403);
  if($key!==null) abort_unless(TeacherAccess::allows('teacher-'.$key,$r->user()),403);
  if($key==='notice.create' && $r->isMethod('post') && $r->input('action')==='publish') abort_unless(TeacherAccess::allows('teacher-notice.publish',$r->user()),403);
  return $next($r);
 }
 private function resource(Request $r):string {
  $resource=$r->route('resource');
  $group=match($resource){'classwork'=>'classwork','assessments'=>'assessment','staff-leave'=>'staff-leave','attendance-changes'=>'attendance-changes','tickets'=>'tickets','inventory-requests'=>'inventory','lesson-plans'=>'planning','student-leaves'=>'student-leaves','student-remarks'=>'student-remarks','health'=>'health','term-remarks'=>'term-remarks','investments'=>'investments','resignations'=>'resignations',default=>abort(404)};
  if($r->isMethod('get'))return $group.'.view';
  if($r->isMethod('delete'))return $group.'.delete';
  if($group==='classwork' && $r->isMethod('put'))return 'classwork.edit';
  return $group.'.'.(in_array($group,['planning','student-remarks','health','term-remarks'],true)?'save':'create');
 }
 private function feed(Request $r):string {
  return match($r->route('feed')){'calendar'=>'calendar.view','library','library-loans'=>'library.view','staff-attendance','hr-attendance'=>'staff-attendance.view','leave-balances'=>'leave-balances.view','performance'=>'self-performance.view','gallery'=>'gallery.view','inventory'=>'inventory.view','learning','instructions','announcements'=>'learning.view','timetable','substitutions'=>'timetable.view','inbox','sent'=>'messages.view','notices'=>'communication.view',default=>abort(404)};
 }
}
