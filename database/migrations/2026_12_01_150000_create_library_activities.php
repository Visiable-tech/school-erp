<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('lc_sessions',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('academic_year_id');$t->unsignedBigInteger('school_class_id');$t->unsignedBigInteger('section_id');$t->foreignId('location_id')->constrained('lc_locations');$t->date('session_date');$t->time('starts_at');$t->time('ends_at');$t->string('activity');$t->timestamps();$t->index(['school_id','session_date']);});
 Schema::create('lc_programmes',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('academic_year_id');$t->foreignId('location_id')->constrained('lc_locations');$t->string('title');$t->string('type');$t->date('starts_on');$t->date('ends_on');$t->text('objectives')->nullable();$t->timestamps();});
 Schema::create('lc_participants',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->foreignId('programme_id')->constrained('lc_programmes');$t->unsignedBigInteger('student_id');$t->string('status');$t->string('result')->nullable();$t->timestamps();$t->unique(['programme_id','student_id']);});
 Schema::create('lc_readings',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('academic_year_id');$t->unsignedBigInteger('student_id');$t->foreignId('book_id')->constrained('lc_books');$t->date('started_on');$t->date('completed_on')->nullable();$t->unsignedTinyInteger('rating')->nullable();$t->text('review')->nullable();$t->text('feedback')->nullable();$t->timestamps();});
 }
 public function down():void {foreach(['readings','participants','programmes','sessions'] as $t) Schema::dropIfExists('lc_'.$t);}
};
