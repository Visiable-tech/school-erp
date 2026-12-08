<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {Schema::create('account_vendor_invoice_audits',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('invoice_id');$t->unsignedBigInteger('user_id');$t->string('action',30);$t->longText('before_data');$t->longText('after_data');$t->timestamp('created_at');$t->index(['school_id','invoice_id']);});}
 public function down(): void {if(DB::table('account_vendor_invoice_audits')->exists())throw new \RuntimeException('Invoice audit history exists.');Schema::dropIfExists('account_vendor_invoice_audits');}
};
