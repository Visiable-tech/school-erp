<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::table('lc_copies',function(Blueprint $b){$b->string('rack',100)->nullable();$b->string('condition_status',20)->default('usable');});
 Schema::table('lc_loans',function(Blueprint $b){$b->unsignedBigInteger('student_id')->nullable()->change();$b->unsignedBigInteger('employee_id')->nullable();$b->decimal('fine_rate',10,2)->default(0);$b->decimal('fine_amount',12,2)->default(0);$b->decimal('fine_paid',12,2)->default(0);});
 Schema::table('lc_policies',function(Blueprint $b){$b->unsignedInteger('employee_limit')->default(5);$b->decimal('fine_rate',10,2)->default(0);});
 }
 public function down(): void {throw new \RuntimeException('Rollback requires manual review of employee loans and fine records.');}
};
