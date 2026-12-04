<?php
namespace App\Support;
class EmployeeAccess {
 const EVENTS=['relieved','suspension','resignation','holiday','extra_duty','remark','mapping'];
 const GROUPS=['dashboard'=>['view'],'records'=>['view','create','edit','delete'],'certificates'=>['view','create','download','delete'],'reports'=>['view']];
 public static function allows($group,$action='view',$user=null): bool {
  $user=$user ?? auth()->user();
  $actions=self::GROUPS[$group] ?? (in_array($group,self::EVENTS,true)?['view','create','delete']:[]);
  if (!$user || !$user->status || !$user->school_id || !in_array($action,$actions,true)) return false;
  return $user->hasRole('Super Admin') || ($user->can('employee-'.$group.'.view') && ($action==='view' || $user->can('employee-'.$group.'.'.$action)));
 }
 public static function landing($user=null): ?string {
  foreach(['dashboard'=>'dashboard','records'=>'index','certificates'=>'certificates','reports'=>'reports'] as $group=>$route) if(self::allows($group,'view',$user)) return 'employee-info.'.$route;
  return null;
 }
 public static function routeAllowed($route,$params=[]): bool {
  $map=['dashboard'=>['dashboard','view'],'index'=>['records','view'],'create'=>['records','create'],'edit'=>['records','edit'],'certificates'=>['certificates','view'],'reports'=>['reports','view'],'events'=>[$params['type']??'','view']];
  $key=substr($route,strlen('employee-info.')); return isset($map[$key]) && self::allows(...$map[$key]);
 }
}
