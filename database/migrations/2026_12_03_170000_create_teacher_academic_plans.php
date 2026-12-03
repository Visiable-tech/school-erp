<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('teacher_syllabus_topics',function(Blueprint $t){
   $t->id(); $t->foreignId('teacher_assignment_id')->constrained('teacher_assignments')->restrictOnDelete();
   $t->string('title',200); $t->text('objectives')->nullable(); $t->date('target_date'); $t->date('completed_on')->nullable(); $t->unsignedTinyInteger('progress')->default(0); $t->text('remarks')->nullable(); $t->timestamps();
  });
  Schema::create('teacher_lesson_plans',function(Blueprint $t){
   $t->id(); $t->foreignId('teacher_syllabus_topic_id')->constrained('teacher_syllabus_topics')->restrictOnDelete();
   $t->date('lesson_date'); $t->string('title',200); $t->text('objectives'); $t->text('activities'); $t->text('resources')->nullable(); $t->text('assessment')->nullable(); $t->enum('status',['planned','completed','rescheduled'])->default('planned'); $t->text('reflection')->nullable(); $t->timestamps();
  });
 }
 public function down(): void {Schema::dropIfExists('teacher_lesson_plans');Schema::dropIfExists('teacher_syllabus_topics');}
};
