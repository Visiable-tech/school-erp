<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const TABLES = [
        'hr_salary_profiles'=>['school_id','employee_id'],
        'hr_gross_salary_rates'=>['school_id','employee_id','effective_from'],
        'hr_payslips'=>['school_id','employee_id','pay_month'],
        'hr_employee_paid_day_overrides'=>['school_id','employee_id','pay_month'],
        'hr_salary_advances'=>[],
        'hr_payroll_adjustments'=>[],
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            throw new RuntimeException('Phase 1C migration requires MySQL/MariaDB.');
        }
        // MySQL DDL auto-commits. Rerun safely after resolving any schema issue.
        foreach (self::TABLES as $table=>$unique) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table,'user_id')) {
                throw new RuntimeException('Install prior HR and Phase 1A+1B migrations first: '.$table);
            }
        }
        if (!Schema::hasColumn('hr_salary_profiles','starts_on')) {
            throw new RuntimeException('Install the Phase 1A+1B migration first.');
        }
        foreach (self::TABLES as $table=>$unique) {
            if (!Schema::hasColumn($table,'employee_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('employee_id')->nullable();
                });
            }
            $column=DB::selectOne('SELECT IS_NULLABLE AS nullable_flag FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?',[$table,'user_id']);
            if ($column && $column->nullable_flag==='NO') {
                if ($table==='hr_gross_salary_rates' && $this->foreignExists($table,'hr_gross_salary_rates_user_id_foreign')) {
                    Schema::table($table,fn(Blueprint $t)=>$t->dropForeign('hr_gross_salary_rates_user_id_foreign'));
                }
                DB::statement("ALTER TABLE `{$table}` MODIFY `user_id` BIGINT UNSIGNED NULL");
            }
            if ($table==='hr_gross_salary_rates' && !$this->foreignExists($table,'hr_gross_salary_rates_user_id_foreign')) {
                Schema::table($table,fn(Blueprint $t)=>$t->foreign('user_id','hr_gross_salary_rates_user_id_foreign')->references('id')->on('users')->restrictOnDelete());
            }
            // Never guess by name; only current school-scoped existing link.
            DB::statement("UPDATE `{$table}` p JOIN erp_employees e ON e.school_id=p.school_id AND e.user_id=p.user_id JOIN users u ON u.id=e.user_id AND u.school_id=e.school_id SET p.employee_id=e.id WHERE p.employee_id IS NULL AND p.user_id IS NOT NULL");
            $index = 'p1c_'.substr(sha1($table),0,12);
            $exists = DB::selectOne('SELECT COUNT(*) AS n FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?',[$table,$index]);
            if (!(int)$exists->n) {
                Schema::table($table,function (Blueprint $t) use ($unique,$index) {
                    if ($unique) $t->unique($unique,$index);
                    else $t->index(['school_id','employee_id'],$index);
                });
            }
            $foreign='p1c_emp_'.substr(sha1($table),0,12);
            if (!$this->foreignExists($table,$foreign)) {
                Schema::table($table,fn(Blueprint $t)=>$t->foreign('employee_id',$foreign)->references('id')->on('erp_employees')->restrictOnDelete());
            }
        }
    }

    private function foreignExists(string $table,string $name): bool
    {
        $row=DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.table_constraints WHERE constraint_schema=DATABASE() AND table_name=? AND constraint_name=? AND constraint_type='FOREIGN KEY'",[$table,$name]);
        return (bool)$row->n;
    }

    public function down(): void
    {
        throw new RuntimeException('Phase 1C cannot be safely rolled back by dropping employee IDs. Restore the pre-install database and code backup.');
    }
};
