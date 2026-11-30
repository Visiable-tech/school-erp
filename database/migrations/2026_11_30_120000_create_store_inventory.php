<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 foreach(['categories','locations','vendors'] as $name) Schema::create('inv_'.$name,function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->string('name');$t->unique(['school_id','name']);$t->timestamps();});
 Schema::create('inv_items',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->foreignId('category_id')->constrained('inv_categories');$t->string('name');$t->string('sku');$t->string('unit')->default('pcs');$t->decimal('reorder_level',14,3)->default(0);$t->unique(['school_id','sku']);$t->timestamps();});
 Schema::create('inv_balances',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->foreignId('item_id')->constrained('inv_items');$t->foreignId('location_id')->constrained('inv_locations');$t->decimal('quantity',14,3)->default(0);$t->decimal('unit_cost',16,4)->default(0);$t->unique(['school_id','item_id','location_id'],'inv_balance_unique');$t->timestamps();});
 Schema::create('inv_movements',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id')->index();$t->unsignedBigInteger('user_id');$t->foreignId('item_id')->constrained('inv_items');$t->foreignId('location_id')->constrained('inv_locations');$t->string('type');$t->decimal('quantity',14,3);$t->decimal('unit_cost',16,4);$t->decimal('balance',14,3);$t->string('reference');$t->string('remarks')->nullable();$t->timestamps();});
 }
 public function down():void {foreach(['movements','balances','items','vendors','locations','categories'] as $name)Schema::dropIfExists('inv_'.$name);}
};
