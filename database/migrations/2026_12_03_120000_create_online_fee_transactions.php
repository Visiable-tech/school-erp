<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('online_fee_transactions',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->unsignedBigInteger('student_id');$t->unsignedBigInteger('academic_year_id');$t->unsignedBigInteger('enrollment_id');$t->string('txnid',40)->unique();$t->string('environment',10);$t->decimal('amount',12,2);$t->json('allocations');$t->string('status',30)->default('pending');$t->string('gateway_id',100)->nullable()->unique();$t->unsignedBigInteger('receipt_id')->nullable()->unique();$t->string('note',255)->nullable();$t->timestamps();$t->index(['school_id','student_id','status']);}); }
 public function down(): void { throw new \RuntimeException('Preserve payment audit records; do not roll back this migration.'); }
};
