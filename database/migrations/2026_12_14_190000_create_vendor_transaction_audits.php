<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('account_vendor_transaction_audits',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('vendor_id');$t->unsignedBigInteger('transaction_id');$t->string('kind',20);$t->string('action',20);$t->unsignedBigInteger('user_id');$t->text('reason');$t->longText('before_data');$t->longText('after_data');$t->timestamp('created_at');$t->index(['school_id','vendor_id']);});}
 public function down(): void {Schema::dropIfExists('account_vendor_transaction_audits');}
};
