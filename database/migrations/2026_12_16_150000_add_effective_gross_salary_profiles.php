<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('hr_salary_profiles', function (Blueprint $table) {
            $table->date('starts_on')->nullable();
        });
        Schema::create('hr_gross_salary_rates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->date('effective_from');
            $table->decimal('gross_salary', 12, 2);
            $table->timestamps();
            $table->unique(['school_id', 'user_id', 'effective_from'], 'hr_gross_rate_school_user_date_unique');
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // A destructive rollback is deliberately blocked after rates have been imported.
        if (\Illuminate\Support\Facades\DB::table('hr_gross_salary_rates')->exists()) {
            throw new \RuntimeException('Gross rates exist. Restore a reviewed backup instead of dropping salary history.');
        }
        Schema::dropIfExists('hr_gross_salary_rates');
        Schema::table('hr_salary_profiles', fn (Blueprint $table) => $table->dropColumn('starts_on'));
    }
};
