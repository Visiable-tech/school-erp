<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
class ErpSecurityAudit extends Command
{
 protected $signature = 'erp:security-audit';
 protected $description = 'Read-only ERP route and permission inventory';
 public function handle(): int
 {
  $permissions = Permission::query()->where('guard_name','web')->pluck('name');
  $this->info('Registered web permissions: '.$permissions->count());
  $this->table(['Role','Permission count'],Role::query()->where('guard_name','web')->withCount('permissions')->get()->map(fn($r)=>[$r->name,$r->permissions_count])->all());
  $rows=[]; $seen=[];
  foreach(Route::getRoutes() as $route){
   $middleware=implode(', ', $route->gatherMiddleware());
   $name=$route->getName()??'';
   $uri=$route->uri();
   $methods=implode('|',$route->methods());
   if(!preg_match('/^(dashboard|access|teacher|principal|transport|inventory-store|library-centre|hr-payroll|employee|accounts|fees|student|admission|front-office|api)/',$uri)) continue;
   $flag=preg_match('/auth|Permission|permission:|role:|can:/i',$middleware)?'Review scope':'Review authentication';
   if($name==='dashboard' && !str_contains($middleware,'role:Super Admin')) $flag='Review Super Admin restriction';
   $rows[]=[$methods,$uri,$name,$middleware,$flag];
   if($name) $seen[$name]=true;
  }
  $this->table(['Methods','URI','Name','Middleware','Review'], $rows);
  $this->warn('Inventory only: middleware presence does not prove authorization. Controller checks, duplicate registrations and record scope require separate tests.');
  return self::SUCCESS;
 }
}
