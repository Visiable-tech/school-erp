<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('front_office_work_items', function (Blueprint $t) {
            $t->string('request_type',40)->nullable();
            $t->date('due_date')->nullable();
            $t->string('communication_channel',25)->nullable();
            $t->foreignId('linked_vendor_id')->nullable()->constrained('account_vendors')->nullOnDelete();
            $t->foreignId('linked_notice_id')->nullable()->constrained('student_notices')->nullOnDelete();
            $t->index(['school_id','kind','status','due_date'],'fow_due_date');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Do not remove Front Office workflow history. Restore a reviewed backup instead.');
    }
};
