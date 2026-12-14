<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  Schema::table('account_vendor_payments',function(Blueprint $t){$t->foreignId('vendor_id')->nullable()->constrained('account_vendors');$t->unsignedBigInteger('academic_year_id')->nullable()->index();$t->text('narration')->nullable();});
  DB::statement('ALTER TABLE account_vendor_payments MODIFY invoice_id BIGINT UNSIGNED NULL');
  DB::statement('ALTER TABLE account_vendor_invoices MODIFY due_date DATE NULL');
  DB::statement('UPDATE account_vendor_payments p JOIN account_vendor_invoices i ON i.id=p.invoice_id AND i.school_id=p.school_id SET p.vendor_id=i.vendor_id,p.academic_year_id=i.academic_year_id');
 }
 public function down(): void {throw new \RuntimeException('Restore backup to roll back vendor ledger migration safely.');}
};
