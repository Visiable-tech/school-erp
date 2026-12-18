<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Never guess the accounting type of existing categories.
        if (DB::table('account_receipt_categories')->whereNotIn('classification', ['income','capital','loan'])->exists()) {
            throw new RuntimeException('Unknown existing receipt category classification. Review before migrating.');
        }

        Schema::create('account_receipt_classifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained('schools');
            $t->string('name', 150);
            $t->string('base_type', 20);
            $t->string('system_key', 20)->nullable();
            $t->unique(['school_id','name'], 'arcl_school_name');
            $t->unique(['school_id','system_key'], 'arcl_school_system');
            $t->timestamps();
        });
        Schema::table('account_receipt_categories', function (Blueprint $t) {
            $t->foreignId('classification_id')->nullable()->constrained('account_receipt_classifications', 'id', 'arc_classification_fk');
        });
        Schema::table('account_cash_documents', function (Blueprint $t) {
            $t->string('classification_name', 150)->nullable();
        });

        DB::table('schools')->select('id')->chunkById(100, function ($schools) {
            foreach ($schools as $school) {
                DB::transaction(function () use ($school) {
                    DB::table('schools')->where('id', $school->id)->lockForUpdate()->first();
                    foreach (['income'=>'Income','capital'=>'Capital / Equity','loan'=>'Loan / Liability'] as $key=>$label) {
                        $id = DB::table('account_receipt_classifications')->insertGetId([
                            'school_id'=>$school->id,'name'=>$label,'base_type'=>$key,'system_key'=>$key,
                            'created_at'=>now(),'updated_at'=>now(),
                        ]);
                        DB::table('account_receipt_categories')->where('school_id',$school->id)
                            ->where('classification',$key)->whereNull('classification_id')->update(['classification_id'=>$id]);
                    }
                });
            }
        });
        // Existing cash documents and journal lines intentionally remain unchanged.
    }

    public function down(): void
    {
        throw new RuntimeException('Classification history must not be dropped. Restore a reviewed backup instead.');
    }
};
