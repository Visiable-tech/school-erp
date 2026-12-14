<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('fee_receipt_edit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('fee_collection_id');
            $table->unsignedBigInteger('edited_by');
            $table->json('before_values');
            $table->json('after_values');
            $table->text('reason');
            $table->timestamp('created_at');
            $table->index(['school_id', 'fee_collection_id']);
        });
    }
    public function down(): void {
        if (\Illuminate\Support\Facades\DB::table('fee_receipt_edit_logs')->exists()) {
            throw new \RuntimeException('Preserve receipt correction history.');
        }
        Schema::dropIfExists('fee_receipt_edit_logs');
    }
};
