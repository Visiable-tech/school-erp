<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('fee_heads', function (Blueprint $t) {
            $t->string('collection_type', 20)->default('scheduled');
        });
        DB::statement('ALTER TABLE student_fee_dues MODIFY student_fee_assignment_id BIGINT UNSIGNED NULL, MODIFY fee_structure_id BIGINT UNSIGNED NULL');
        Schema::table('student_fee_dues', function (Blueprint $t) {
            $t->uuid('on_demand_key')->nullable()->unique();
            $t->unsignedBigInteger('on_demand_created_by')->nullable();
        });
    }
    public function down(): void {
        if (DB::table('student_fee_dues')->whereNull('student_fee_assignment_id')->orWhereNull('fee_structure_id')->exists()) {
            throw new RuntimeException('Cannot roll back while independent fee demands exist.');
        }
        DB::statement('ALTER TABLE student_fee_dues MODIFY student_fee_assignment_id BIGINT UNSIGNED NOT NULL, MODIFY fee_structure_id BIGINT UNSIGNED NOT NULL');
        Schema::table('student_fee_dues', function (Blueprint $t) {
            $t->dropUnique(['on_demand_key']);
            $t->dropColumn(['on_demand_key','on_demand_created_by']);
        });
        Schema::table('fee_heads', fn (Blueprint $t) => $t->dropColumn('collection_type'));
    }
};
