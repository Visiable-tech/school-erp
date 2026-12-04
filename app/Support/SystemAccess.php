<?php
namespace App\Support;
class SystemAccess {
 public static function allows(string $permission): bool {
  $u=auth()->user();
  return $u && $u->status && ($u->hasRole('Super Admin') || ($u->hasRole('Admin') && $u->school_id && $u->can($permission)));
 }
}
