<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('fee_advances',function(Blueprint $t){
 $t->id(); foreach(['school','student','student_enrollment','academic_year','fee_head'] as $name) $t->foreignId($name.'_id')->constrained();
 $t->foreignId('account_id')->constrained('account_ledger_accounts'); $t->foreignId('journal_id')->nullable()->unique()->constrained('account_journals');
 $t->decimal('amount',14,2); $t->date('payment_date'); $t->string('reference',100)->nullable(); $t->string('remarks',255)->nullable(); $t->uuid('request_key')->unique(); $t->foreignId('created_by')->constrained('users'); $t->timestamps();
 $t->index(['school_id','student_id','academic_year_id','fee_head_id'],'fee_advances_balance_idx');
 }); }
 public function down(): void
{
    if (\Illuminate\Support\Facades\DB::table('fee_advances')->exists()) {
        throw new \RuntimeException(
            'Cannot rollback: advance payment records exist.'
        );
    }

    \Illuminate\Support\Facades\Schema::dropIfExists('fee_advances');
}
};
