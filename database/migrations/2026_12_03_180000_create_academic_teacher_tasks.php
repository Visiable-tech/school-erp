<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('academic_teacher_tasks',function(Blueprint $t){
 $t->id(); $t->foreignId('teacher_assignment_id')->constrained('teacher_assignments')->restrictOnDelete(); $t->foreignId('created_by')->constrained('users')->restrictOnDelete(); $t->string('title',200); $t->text('description'); $t->date('due_on'); $t->string('priority',12); $t->string('status',20)->default('pending'); $t->text('response')->nullable(); $t->timestamp('completed_at')->nullable(); $t->timestamps(); $t->index(['teacher_assignment_id','status','due_on'],'att_assignment_status_due'); }); }
 public function down(): void {Schema::dropIfExists('academic_teacher_tasks');}
};
