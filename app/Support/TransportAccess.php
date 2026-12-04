<?php
namespace App\Support;
class TransportAccess {
 const TYPES = ['vehicles','staff','trips','attendance','maintenance','fuel','documents','settings'];
 public static function allows($permission, $user = null): bool {
  $user = $user ?? auth()->user();
  return $user && $user->status && $user->school_id && ($user->hasRole('Super Admin') || $user->can($permission));
 }
 public static function register($type,$action='view'): bool {
  return in_array($type,self::TYPES,true) && self::allows('transport-'.$type.'.view') && ($action==='view' || self::allows('transport-'.$type.'.'.$action));
 }
 public static function fee($group,$action): bool {
  return self::allows('transport-fees.view') && self::allows('transport-'.$group.'.'.$action);
 }
}
