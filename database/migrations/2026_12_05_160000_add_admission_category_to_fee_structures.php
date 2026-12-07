<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('fee_structures', function (Blueprint $table) {
            $table->string('admission_category', 16)->default('all')->after('section_id');
        });
    }
    public function down(): void {
        Schema::table('fee_structures', function (Blueprint $table) {
            $table->dropColumn('admission_category');
        });
    }
};
