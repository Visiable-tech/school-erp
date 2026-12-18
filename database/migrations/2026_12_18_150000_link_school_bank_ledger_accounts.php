<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('account_ledger_accounts', function (Blueprint $table) {
            $table->foreignId('school_account_id')->nullable()
                ->constrained('school_accounts')->restrictOnDelete();
            $table->unique('school_account_id', 'ledger_school_bank_unique');
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('Restore the pre-install backup or perform a reviewed migration; linked ledger history must not be detached.');
    }
};
