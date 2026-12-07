<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){Schema::create('account_expense_edit_logs',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('expense_id');$t->unsignedBigInteger('edited_by');$t->json('before_data');$t->json('after_data');$t->timestamp('created_at');$t->index(['school_id','expense_id']);});}
 public function down(){Schema::dropIfExists('account_expense_edit_logs');}
};
