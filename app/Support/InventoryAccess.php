<?php
namespace App\Support;
class InventoryAccess {
 public const PERMISSIONS = ['inventory-dashboard.view','inventory-categories.view','inventory-categories.create','inventory-locations.view','inventory-locations.create','inventory-vendors.view','inventory-vendors.create','inventory-items.view','inventory-items.create','inventory-inward.view','inventory-inward.create','inventory-outward.view','inventory-outward.create','inventory-transfer.view','inventory-transfer.create','inventory-ledger.view'];
 public static function allows(string $permission, $user=null): bool {
  $user=$user??auth()->user();
  return $user && $user->school_id && in_array($permission,self::PERMISSIONS,true) && ($user->hasRole('Super Admin') || $user->can($permission));
 }
 public static function page(string $route, ?string $arg=null, bool $write=false): bool {
  $prefix=match($route){'dashboard'=>'dashboard','ledger'=>'ledger','master'=>in_array($arg,['categories','locations','vendors','items'],true)?$arg:null,'stock'=>in_array($arg,['inward','outward','transfer'],true)?$arg:null,default=>null};
  return $prefix!==null && self::allows('inventory-'.$prefix.'.view') && (!$write || self::allows('inventory-'.$prefix.'.create'));
 }
}
