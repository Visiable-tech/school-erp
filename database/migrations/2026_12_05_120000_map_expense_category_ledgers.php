<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Services\ExpenseCategoryLedger;
return new class extends Migration {
 public function up(): void {
  if(!Schema::hasColumn('account_expense_categories','ledger_account_id')) {
   Schema::table('account_expense_categories',function(Blueprint $t){$t->foreignId('ledger_account_id')->nullable()->constrained('account_ledger_accounts')->restrictOnDelete();});
  }
  DB::transaction(function(){DB::table('account_expense_categories')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $c) ExpenseCategoryLedger::resolve($c->school_id,$c->id);});});
 }
 public function down(): void {Schema::table('account_expense_categories',function(Blueprint $t){$t->dropConstrainedForeignId('ledger_account_id');});}
};
