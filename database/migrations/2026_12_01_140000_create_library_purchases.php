<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
public function up(): void {
Schema::create('lc_suppliers',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id')->index();$t->string('name');$t->string('phone')->nullable();$t->string('email')->nullable();$t->text('address')->nullable();$t->timestamps();});
Schema::create('lc_purchases',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id')->index();$t->foreignId('book_id')->constrained('lc_books');$t->foreignId('location_id')->constrained('lc_locations');$t->foreignId('supplier_id')->nullable()->constrained('lc_suppliers');$t->unsignedInteger('quantity');$t->unsignedInteger('received')->default(0);$t->decimal('unit_price',12,2);$t->string('status')->default('requested');$t->string('order_no')->nullable();$t->unique(['school_id','order_no']);$t->timestamps();});
Schema::create('lc_receipts',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id')->index();$t->foreignId('purchase_id')->constrained('lc_purchases');$t->unsignedInteger('quantity');$t->string('invoice_no');$t->decimal('invoice_amount',14,2);$t->string('invoice_path')->nullable();$t->date('received_on');$t->timestamps();});
Schema::create('lc_periodicals',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id')->index();$t->string('title');$t->string('frequency');$t->foreignId('supplier_id')->constrained('lc_suppliers');$t->date('starts_on');$t->date('ends_on');$t->decimal('cost',12,2);$t->timestamps();});
}
public function down(): void {foreach(['periodicals','receipts','purchases','suppliers'] as $t)Schema::dropIfExists('lc_'.$t);}
};
