<?php
namespace App\Support;
class ModuleLanding {
 public static function resolve($user): array {
  $items=ModuleNavigation::entries($user);
  $priority=['dashboard','principal.dashboard','teacher.coordinator-monitoring.dashboard'];
  if($user && $user->hasRole('Accounts')) $priority=array_merge($priority,['fees.dashboard','accounts.index']);
  if($user && $user->hasRole('Teacher')) $priority[]='teacher.dashboard';
  foreach($priority as $route) foreach($items as $item) if($item['route']===$route) return [$route,$item['module']];
  if($items) return [$items[0]['route'],$items[0]['module']];
  return ['modules.index','administration'];
 }
}
