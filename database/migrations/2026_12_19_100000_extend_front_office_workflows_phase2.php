<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('front_office_work_items', function(Blueprint $t) {
            $t->string('external_reference',150)->nullable();
            $t->decimal('quantity',12,3)->nullable();
            $t->string('unit',30)->nullable();
            $t->string('carrier',150)->nullable();
            $t->string('destination',255)->nullable();
            $t->string('storage_location',150)->nullable();
            $t->string('person_type',20)->nullable();
            $t->string('authorized_by',150)->nullable();
            $t->string('completion_by',150)->nullable();
            $t->date('completion_date')->nullable();
            $t->dateTime('expected_return_at')->nullable();
            $t->dateTime('exit_at')->nullable();
            $t->dateTime('return_at')->nullable();
            $t->index(['school_id','kind','external_reference'],'fow_external_ref');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Do not remove Front Office workflow history. Restore a reviewed backup instead.');
    }
};
