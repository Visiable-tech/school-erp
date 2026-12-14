<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('student_fee_override_logs',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('assignment_id');$t->unsignedBigInteger('due_id');$t->decimal('old_amount',12,2);$t->decimal('new_amount',12,2);$t->string('reason');$t->unsignedBigInteger('changed_by');$t->timestamp('created_at');$t->index(['school_id','assignment_id']);});}
 public function down():void {Schema::dropIfExists('student_fee_override_logs');}
};
