<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {public function up(){Schema::create('account_fund_transfers',function(Blueprint $t){$t->id();$t->foreignId('school_id')->constrained('schools');$t->date('transfer_date');$t->foreignId('from_account_id')->constrained('account_ledger_accounts');$t->foreignId('to_account_id')->constrained('account_ledger_accounts');$t->decimal('amount',14,2);$t->string('mode',20);$t->string('reference',100)->nullable();$t->string('remarks',180)->nullable();$t->string('document_path')->nullable();$t->uuid('token');$t->unique(['school_id','token']);$t->unsignedBigInteger('created_by');$t->foreignId('journal_id')->nullable()->constrained('account_journals');$t->foreignId('reversal_journal_id')->nullable()->constrained('account_journals');$t->timestamps();});}public function down(){Schema::dropIfExists('account_fund_transfers');}};
