<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('lc_resources',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id')->index();$t->string('title');$t->text('description')->nullable();$t->string('audience',20);$t->unsignedBigInteger('school_class_id')->nullable();$t->string('path')->nullable();$t->string('original_name')->nullable();$t->text('url')->nullable();$t->boolean('published')->default(true);$t->timestamps();});}
 public function down():void {Schema::dropIfExists('lc_resources');}
};
