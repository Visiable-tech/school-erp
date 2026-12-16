<?php

namespace Tests\Unit;

use App\Services\GrossSalaryImport;
use PHPUnit\Framework\TestCase;

class GrossSalaryImportTest extends TestCase
{
    public function test_normalizes_honorific_case_and_whitespace(): void
    {
        self::assertSame('RITA ADAK', GrossSalaryImport::normalize(' Mrs.  Rita  Adak '));
        self::assertNotSame(GrossSalaryImport::normalize('Rita Adak'), GrossSalaryImport::normalize('Rita Adhikary'));
    }
    public function test_parses_only_requested_columns(): void
    {
        $path = tempnam(sys_get_temp_dir(),'gross');
        try {
            file_put_contents($path,"Employee ID,Employee,Month,Gross salary,Net salary,Paid,Outstanding\nDWPS001,Sample Name,Nov-26,10000,9999,8888,1111\n");
            self::assertSame([['code'=>'DWPS001','name'=>'Sample Name','gross'=>'10000.00']],GrossSalaryImport::read([$path]));
        } finally { unlink($path); }
    }
    public function test_invalid_date_is_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        GrossSalaryImport::validateDate('2026-11-15');
    }
    public function test_negative_salary_is_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(),'gross');
        try {
            file_put_contents($path,"Employee ID,Employee,Gross salary\nDWPS001,Sample Name,-500\n");
            $this->expectException(\RuntimeException::class);
            GrossSalaryImport::read([$path]);
        } finally { unlink($path); }
    }
}
