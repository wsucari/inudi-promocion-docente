<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merits', function(Blueprint $t) {
            $t->id();
            $t->foreignId('evaluation_period_id')->constrained()->restrictOnDelete();
            $t->foreignId('regulation_subcriterion_id')->constrained('regulation_subcriteria')->restrictOnDelete();
            $t->string('title',240);
            $t->date('start_date');
            $t->date('end_date');
            $t->decimal('quantity',8,2)->default(1);
            $t->string('author_role',12)->default('author');
            $t->string('bonus_code',40)->default('none');
            $t->string('identifier',200)->nullable();
            $t->string('institution',200)->nullable();
            $t->string('language',80)->nullable();
            $t->decimal('load_average',8,2)->nullable();
            $t->decimal('load_min',8,2)->nullable();
            $t->decimal('performance_average',8,2)->nullable();
            $t->boolean('special_load')->default(false);
            $t->text('notes')->nullable();
            $t->boolean('confirmed')->default(false);
            $t->boolean('bonus_confirmed')->default(false);
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
            $t->index(['evaluation_period_id','archived_at','end_date']);
        });
        Schema::create('merit_documents', function(Blueprint $t){
            $t->id();
            $t->foreignId('merit_id')->constrained()->restrictOnDelete();
            $t->string('original_name',240);
            $t->string('storage_path',300)->unique();
            $t->string('mime_type',100);
            $t->unsignedBigInteger('size_bytes');
            $t->string('sha256',64);
            $t->timestamp('removed_at')->nullable();
            $t->timestamps();
            $t->index(['merit_id','removed_at']);
            $t->index('sha256');
        });
        Schema::create('merit_audit_logs', function(Blueprint $t){
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('merit_id')->constrained()->restrictOnDelete();
            $t->string('action',40);
            $t->foreignId('merit_document_id')->nullable()->constrained('merit_documents')->restrictOnDelete();
            $t->timestamp('created_at');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('merit_audit_logs');
        Schema::dropIfExists('merit_documents');
        Schema::dropIfExists('merits');
    }
};
