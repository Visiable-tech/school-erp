<?php
namespace App\Http\Middleware;
use Closure;
use App\Support\LibraryAccess;
class LibraryPermission {
 public function handle($request,Closure $next,string $mode,string $action='view') {
  $kind=$request->route('kind');
  $group=$mode;
  switch($mode){
   case 'records': $group=$kind; break;
   case 'store': $group=$kind; $action=match($kind){'loans'=>'issue','policies'=>'save','categories','locations','books','copies','reservations'=>'create',default=>'invalid'}; break;
   case 'edit': $group=in_array($kind,['books','copies'],true)?$kind:'invalid'; $action='edit'; break;
   case 'loan': $group='loans'; $action=in_array($request->route('action'),['return','renew'],true)?$request->route('action'):'invalid'; break;
   case 'purchase-store': $group='purchase'; $action=match($kind){'suppliers'=>'suppliers','purchases'=>'create','periodicals'=>'periodicals',default=>'invalid'}; break;
   case 'activity-store': $group='activities'; $action=in_array($kind,['sessions','programmes','participants','readings'],true)?$kind:'invalid'; break;
  }
  abort_unless(is_string($group) && LibraryAccess::action($group,$action),403);
  if($group==='books' && $action==='import') foreach(['books','copies','categories','locations'] as $g) abort_unless(LibraryAccess::action($g,'create'),403);
  if($group==='purchase' && $action==='receive') abort_unless(LibraryAccess::action('copies','create'),403);
  return $next($request);
 }
}
