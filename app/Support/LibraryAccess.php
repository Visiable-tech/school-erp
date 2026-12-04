<?php
namespace App\Support;
class LibraryAccess {
 public const PERMISSIONS = ['library-dashboard.view','library-categories.view','library-categories.create','library-locations.view','library-locations.create','library-books.view','library-books.create','library-books.edit','library-books.import','library-copies.view','library-copies.create','library-copies.edit','library-loans.view','library-loans.issue','library-loans.return','library-loans.renew','library-loans.fine','library-reservations.view','library-reservations.create','library-reservations.cancel','library-overdue.view','library-policies.view','library-policies.save','library-reports.view','library-purchase.view','library-purchase.suppliers','library-purchase.create','library-purchase.order','library-purchase.receive','library-purchase.invoice','library-purchase.periodicals','library-activities.view','library-activities.sessions','library-activities.programmes','library-activities.participants','library-activities.readings','library-activities.complete','library-digital.view','library-digital.create','library-digital.toggle','library-digital.download'];
 public static function allows(string $permission,$user=null): bool {
  $user=$user??auth()->user();
  return $user && $user->school_id && in_array($permission,self::PERMISSIONS,true) && ($user->hasRole('Super Admin') || $user->can($permission));
 }
 public static function action(string $group,string $action='view',$user=null): bool {
  return self::allows('library-'.$group.'.view',$user) && self::allows('library-'.$group.'.'.$action,$user);
 }
}
