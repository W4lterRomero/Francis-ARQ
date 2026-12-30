<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('sheet_key');
            $table->string('code', 10)->nullable();
            $table->string('name');
            $table->string('level', 60);
            $table->unsignedInteger('revision')->default(1);
            $table->string('disk', 30);
            $table->string('path');
            $table->string('original_name');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'sheet_key', 'revision']);
            $table->index(['project_id', 'approved_at']);
        });

        Schema::create('site_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('sheet_code', 10)->nullable();
            $table->unsignedInteger('weight')->default(1);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('blocked_reason')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_items');
        Schema::dropIfExists('plan_sheets');
    }
};
