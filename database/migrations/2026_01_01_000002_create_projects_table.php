<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('client_name')->nullable();
            $table->string('location')->nullable();
            $table->string('base_scale')->default('1:50');
            $table->date('due_date')->nullable();
            $table->string('responsible')->nullable();
            $table->string('revision')->default('Rev. 0');
            $table->string('status')->default('en_progreso')->index();
            $table->text('notes_markdown')->nullable();
            $table->json('custom_fields')->nullable();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
