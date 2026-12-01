<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 foreach(['categories','locations'] as $t) Schema::create('lc_'.$t,function(Blueprint $b){$b->id();$b->unsignedBigInteger('school_id');$b->string('name');$b->unique(['school_id','name']);$b->timestamps();});
 Schema::create('lc_books',function(Blueprint $b){$b->id();$b->unsignedBigInteger('school_id');$b->foreignId('category_id')->constrained('lc_categories');$b->string('title');$b->string('author')->nullable();$b->string('isbn')->nullable();$b->timestamps();});
 Schema::create('lc_copies',function(Blueprint $b){$b->id();$b->unsignedBigInteger('school_id');$b->foreignId('book_id')->constrained('lc_books');$b->foreignId('location_id')->constrained('lc_locations');$b->string('accession');$b->unique(['school_id','accession']);$b->timestamps();});
 Schema::create('lc_loans',function(Blueprint $b){$b->id();$b->unsignedBigInteger('school_id');$b->foreignId('copy_id')->constrained('lc_copies');$b->unsignedBigInteger('student_id');$b->unsignedBigInteger('active_copy_id')->nullable()->unique();$b->date('issued_on');$b->date('due_on');$b->date('returned_on')->nullable();$b->unsignedInteger('renewals')->default(0);$b->timestamps();});
 Schema::create('lc_reservations',function(Blueprint $b){$b->id();$b->unsignedBigInteger('school_id');$b->foreignId('book_id')->constrained('lc_books');$b->unsignedBigInteger('student_id');$b->string('status')->default('waiting');$b->timestamps();});
 Schema::create('lc_policies',function(Blueprint $b){$b->id();$b->unsignedBigInteger('school_id')->unique();$b->unsignedInteger('loan_days')->default(14);$b->unsignedInteger('student_limit')->default(3);$b->unsignedInteger('renewal_limit')->default(1);$b->timestamps();});
 }
 public function down(): void {foreach(['policies','reservations','loans','copies','books','locations','categories'] as $t) Schema::dropIfExists('lc_'.$t);}
};
