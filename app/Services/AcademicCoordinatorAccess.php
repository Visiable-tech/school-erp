<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
class AcademicCoordinatorAccess {
 public const PERMISSIONS=['attendance','homework','classwork','assessments','notices','performance','reports','tasks'];
 public function appointment(User $user,int $year) {
  if(!$user->school_id || !$user->status || !$user->hasRole('Teacher')) return null;
  $appointment=DB::table('academic_coordinators')->where('school_id',$user->school_id)->where('academic_year_id',$year)->where('teacher_user_id',$user->id)->where('active',1)->first();
  if($appointment) $appointment->permissions=json_encode(\App\Support\AcademicOversightAccess::effective($user,json_decode($appointment->permissions,true)??[]));
  return $appointment;
 }
 public function sections(User $user,int $year,?string $permission=null) {
  $q=DB::table('sections as s')->join('school_classes as c','c.id','=','s.school_class_id')->where('s.school_id',$user->school_id)->where('c.school_id',$user->school_id)->where('s.academic_year_id',$year)->where('s.status',1)->where('c.status',1);
  abort_unless($user->school_id && $user->status && DB::table('academic_years')->where('school_id',$user->school_id)->where('id',$year)->exists(),403);
  if($user->hasRole('Super Admin')) return $q->select('s.id');
  $a=$this->appointment($user,$year); abort_unless($a,403);
  if($permission!==null) abort_unless(in_array($permission,self::PERMISSIONS,true)&&in_array($permission,json_decode($a->permissions,true)??[],true),403);
  $scopes=DB::table('academic_coordinator_scopes')->where('academic_coordinator_id',$a->id)->get();
  return $q->where(function($q)use($scopes){$q->whereRaw('1=0')->orWhereIn('c.wing_id',$scopes->where('scope_type','wing')->pluck('scope_id'))->orWhereIn('c.id',$scopes->where('scope_type','class')->pluck('scope_id'))->orWhereIn('s.id',$scopes->where('scope_type','section')->pluck('scope_id'));})->select('s.id');
 }
 public function assignments(User $user,int $year,?string $permission=null){
  return DB::table('teacher_assignments')->where('school_id',$user->school_id)->where('academic_year_id',$year)->where('status',1)->whereIn('section_id',$this->sections($user,$year,$permission));
 }
}
