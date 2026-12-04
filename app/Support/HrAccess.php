<?php
namespace App\Support;
class HrAccess {
 const GROUPS=['dashboard'=>['view'],'masters'=>['view','create','edit','deactivate'],'attendance'=>['view','save'],'shifts'=>['view','save'],'overtime'=>['view'],'paid-days'=>['view','calculate','override'],'profiles'=>['view','save'],'advances'=>['view','create','review'],'adjustments'=>['view','save','delete'],'runs'=>['view','generate','finalize'],'payslips'=>['view']];
 const ROUTES=['dashboard'=>'dashboard.view','masters.index'=>'masters.view','masters.create'=>'masters.create','masters.store'=>'masters.create','masters.edit'=>'masters.edit','masters.update'=>'masters.edit','masters.destroy'=>'masters.deactivate','attendance.daily'=>'attendance.view','attendance.daily.store'=>'attendance.save','attendance.shifts'=>'shifts.view','attendance.shifts.store'=>'shifts.save','attendance.overtime'=>'overtime.view','attendance.paid-days'=>'paid-days.view','attendance.paid-days.calculate'=>'paid-days.calculate','attendance.paid-days.override'=>'paid-days.override','processing.profiles'=>'profiles.view','processing.profiles.save'=>'profiles.save','processing.advances'=>'advances.view','processing.advances.save'=>'advances.create','processing.advances.review'=>'advances.review','processing.adjustments'=>'adjustments.view','processing.adjustments.save'=>'adjustments.save','processing.adjustments.delete'=>'adjustments.delete','processing.runs'=>'runs.view','processing.runs.generate'=>'runs.generate','processing.runs.finalize'=>'runs.finalize','processing.slips'=>'payslips.view','processing.slips.show'=>'payslips.view'];
 public static function allows(string $key,$user=null):bool {
  $user=$user??auth()->user(); [$group,$action]=array_pad(explode('.', $key,2),2,'');
  if(!$user || !$user->status || !$user->school_id || !in_array($action,self::GROUPS[$group]??[],true)) return false;
  return $user->hasRole('Super Admin') || ($user->can('hr-'.$group.'.view') && ($action==='view'||$user->can('hr-'.$key)));
 }
 public static function routeAllowed(string $route,$user=null):bool {
  $user=$user??auth()->user();
  if(str_starts_with($route,'hr-payroll.')) return self::allows(self::ROUTES[substr($route,11)]??'', $user);
  if($route==='employee-info.create') return EmployeeAccess::allows('records','create',$user);
  if($route==='employee-info.reports') return EmployeeAccess::allows('reports','view',$user);
  return $user && $user->hasAnyRole(['Admin','Super Admin']);
 }
 public static function landing($user=null):?string {
  foreach(self::ROUTES as $route=>$key) if(str_ends_with($key,'.view') && !str_starts_with($route,'masters.') && $route!=='processing.slips.show' && self::allows($key,$user)) return 'hr-payroll.'.$route;
  return null;
 }
 public static function enforce($request):void {abort_unless(self::routeAllowed($request->route()->getName(),$request->user()),403);}
}
