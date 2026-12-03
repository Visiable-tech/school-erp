<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('academic_coordinators',function(Blueprint $t){
   $t->id(); $t->foreignId('school_id')->constrained(); $t->foreignId('academic_year_id')->constrained(); $t->foreignId('teacher_user_id')->constrained('users'); $t->string('designation',100); $t->boolean('active')->default(true); $t->json('permissions'); $t->foreignId('created_by')->constrained('users'); $t->timestamps(); $t->unique(['school_id','academic_year_id','teacher_user_id'],'ac_teacher_year_unique');
  });
  Schema::create('academic_coordinator_scopes',function(Blueprint $t){
   $t->id(); $t->foreignId('academic_coordinator_id')->constrained()->cascadeOnDelete(); $t->string('scope_type',10); $t->unsignedBigInteger('scope_id'); $t->unique(['academic_coordinator_id','scope_type','scope_id'],'ac_scope_unique');
  });
 }
 public function down(): void { Schema::dropIfExists('academic_coordinator_scopes'); Schema::dropIfExists('academic_coordinators'); }
};
