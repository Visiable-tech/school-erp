<?php
namespace App\Support;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class ModuleNavigation {
 public static function entries($u): array {
  if (!$u || !$u->status) return [];
  $super=$u->hasRole('Super Admin'); $admin=$u->hasRole('Admin'); $school=(bool)$u->school_id;
  $items=[];
  $add=function($ok,$route,$module,$label,$icon) use (&$items) { if($ok && $route && Route::has($route)) $items[] = compact('route','module','label','icon'); };
  $add($super && $school,'dashboard','administration','Main Dashboard','grid-3x3-gap');
  $academic=($super||$admin)&&Route::has('academic-management.dashboard');
  $add($school && ($academic||$u->can('academic-year.view')),$academic?'academic-management.dashboard':'academic-years.index','academic','Academic Management','mortarboard');
  $add($school && $u->can('admission-application.view') && $u->can('admission-enquiry.view'),'admission.dashboard','admission','Admission Management','person-plus');
  $add($school && $u->can('front-office.view'),'front-office.index','front-office','Front Office Management','people');
  $add($school && ($super||$admin||$u->can('student.view')),'student-information.dashboard','students','Student Information System','people');
  $finance=$u->can('fee-head.view')&&Route::has('fees.dashboard')?'fees.dashboard':($u->can('accounts.view')?'accounts.index':null);
  $add($school && $finance,$finance,'fees','Accounts & Fee Management','cash-stack');
  $add(TransportAccess::allows('transport-dashboard.view',$u),'transport.dashboard','transport','Transport Management','bus-front');
  $add(true,EmployeeAccess::landing($u),'employee','Employee Information System','person-vcard');
  $add(true,HrAccess::landing($u),'hr','HR & Payroll Management','wallet2');
  $add(($u->hasRole('Teacher')||$super)&&TeacherAccess::allows('teacher-dashboard.view',$u),'teacher.dashboard','teacher','Teacher Portal','person-workspace');
  $add(InventoryAccess::allows('inventory-dashboard.view',$u),'inventory-store.dashboard','inventory-store','Inventory & Store Management','box-seam');
  $add(LibraryAccess::action('dashboard','view',$u),'library-centre.dashboard','library-centre','Library Management','book');
  $add($u->hasRole('Principal')&&AcademicOversightAccess::allows($u,'principal-dashboard.view'),'principal.dashboard','principal','Principal Portal','mortarboard');
  $appointed=$school && $u->hasRole('Teacher') && AcademicOversightAccess::allows($u,'academic-coordinator-dashboard.view') && Schema::hasTable('academic_coordinators') && DB::table('academic_coordinators as ac')->join('academic_years as ay','ay.id','=','ac.academic_year_id')->where('ac.school_id',$u->school_id)->where('ay.school_id',$u->school_id)->where('ac.teacher_user_id',$u->id)->where('ac.active',1)->exists();
  $add($appointed,'teacher.coordinator-monitoring.dashboard','teacher','Academic Coordinator','person-check');
  $add($super||($admin&&$school&&$u->can('user.view')),'access.users.index','administration','User Management','people');
  $add($super,'access.roles.index','administration','Roles & Permissions','shield-lock');
  $add($school&&($super||($admin&&$u->can('audit.view'))),'user-activity-logs.index','administration','User Activity','person-badge');
  return $items;
 }
}
