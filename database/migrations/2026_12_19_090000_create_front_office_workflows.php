<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('front_office_work_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools');
            $t->string('kind', 20);
            $t->date('record_date');
            $t->time('record_time')->nullable();
            $t->string('contact_name', 150);
            $t->string('mobile', 30)->nullable();
            $t->string('student_name', 150)->nullable();
            $t->string('assigned_to', 150)->nullable();
            $t->string('subject', 200);
            $t->text('details')->nullable();
            $t->string('priority', 15)->nullable();
            $t->string('direction', 15)->nullable();
            $t->date('callback_date')->nullable();
            $t->string('status', 25);
            $t->text('resolution')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('updated_by')->constrained('users');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['school_id','kind','record_date'],'fow_school_kind_date');
            $t->index(['school_id','kind','status','callback_date'],'fow_school_kind_status');
        });
        Schema::create('front_office_work_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools');
            $t->foreignId('work_item_id')->constrained('front_office_work_items');
            $t->string('from_status',25)->nullable();
            $t->string('to_status',25);
            $t->foreignId('changed_by')->constrained('users');
            $t->timestamp('changed_at');
            $t->index(['school_id','work_item_id'],'fow_history_item');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Front office workflow records must not be removed by rollback. Restore a reviewed backup instead.');
    }
};
