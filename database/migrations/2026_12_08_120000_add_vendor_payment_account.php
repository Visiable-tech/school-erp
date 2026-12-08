<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {Schema::table('account_vendor_payments',function(Blueprint $t){$t->foreignId('account_id')->nullable()->constrained('account_ledger_accounts');});}
 public function down(): void {if(DB::table('account_vendor_payments')->whereNotNull('account_id')->exists())throw new \RuntimeException('Posted vendor payments exist.');Schema::table('account_vendor_payments',function(Blueprint $t){$t->dropConstrainedForeignId('account_id');});}
};
