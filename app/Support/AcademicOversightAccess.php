<?php
namespace App\Support;
class AcademicOversightAccess {
 public const SCOPE = ['attendance','homework','classwork','assessments','notices','performance','reports','tasks'];
 public static function allows($user,string $key): bool {
  return $user && $user->status && $user->school_id && ($user->hasRole('Super Admin') || $user->can($key));
 }
 public static function effective($user,array $permissions): array {
  return array_values(array_filter(self::SCOPE,fn($key)=>in_array($key,$permissions,true) && self::allows($user,'academic-coordinator-'.$key.'.view')));
 }
}
