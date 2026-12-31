<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_pins', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('sheet_key');
            $table->unsignedSmallInteger('page')->default(1);
            $table->decimal('x', 7, 6);
            $table->decimal('y', 7, 6);
            $table->text('body');
            $table->string('responsible', 120)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'sheet_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_pins');
    }
};
