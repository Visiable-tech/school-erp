<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){
  Schema::create('account_receipt_categories',function(Blueprint $t){
   $t->id();$t->foreignId('school_id')->constrained('schools');$t->string('name',150);$t->string('classification',20);
   $t->foreignId('ledger_account_id')->constrained('account_ledger_accounts');$t->boolean('active')->default(true);
   $t->unique(['school_id','name'],'arc_school_name');$t->timestamps();
  });
  Schema::create('account_cash_documents',function(Blueprint $t){
   $t->id();$t->foreignId('school_id')->constrained('schools');$t->foreignId('academic_year_id')->nullable()->constrained('academic_years');
   $t->string('kind',20);$t->string('reference',40)->nullable();$t->uuid('token');$t->date('entry_date');
   $t->foreignId('account_id')->constrained('account_ledger_accounts');$t->foreignId('offset_id')->constrained('account_ledger_accounts');
   $t->foreignId('category_id')->nullable()->constrained('account_receipt_categories');$t->string('category_name',150);$t->string('classification',20);
   $t->decimal('amount',14,2);$t->string('side',6);$t->string('received_from',150)->nullable();$t->string('mode',30)->nullable();
   $t->string('bank_reference',150)->nullable();$t->text('remarks')->nullable();$t->string('document_path')->nullable();
   $t->foreignId('journal_id')->nullable()->constrained('account_journals');$t->unsignedBigInteger('reverses_id')->nullable();
   $t->unique(['school_id','reference'],'acd_school_ref');$t->unique(['school_id','token'],'acd_school_token');$t->unique('journal_id');
   $t->index(['school_id','kind','entry_date'],'acd_school_kind_date');$t->index(['school_id','reverses_id'],'acd_reverses');$t->timestamps();
  });
  Schema::create('account_receipt_sequences',function(Blueprint $t){
   $t->foreignId('school_id')->constrained('schools');$t->foreignId('academic_year_id')->constrained('academic_years');
   $t->string('year_label',9);$t->unsignedBigInteger('last_number');$t->primary(['school_id','academic_year_id'],'ars_pk');$t->unique(['school_id','year_label'],'ars_year_label');
  });
 }
 public function down(){throw new \RuntimeException('Financial document history must not be dropped. Restore a reviewed backup instead.');}
};
