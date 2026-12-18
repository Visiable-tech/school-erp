<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('account_vendor_payments', function (Blueprint $table) {
            $table->string('payment_no', 40)->nullable();
            $table->unique(['school_id', 'payment_no'], 'vendor_payment_no_unique');
        });
        Schema::create('account_vendor_payment_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('year_label', 9);
            $table->unsignedBigInteger('last_number')->default(0);
            $table->unique(['school_id','academic_year_id'], 'vendor_pmt_year_unique');
            $table->unique(['school_id','year_label'], 'vendor_pmt_label_unique');
        });
    }
    public function down(): void
    {
        throw new \RuntimeException('Permanent payment references must not be erased. Restore a reviewed pre-install backup if rollback is needed.');
    }
};
