<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_sheets', function (Blueprint $table) {
            $table->string('source_path')->nullable();
            $table->unsignedBigInteger('source_modified')->nullable();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('plan_sheets', function (Blueprint $table) {
            $table->dropColumn(['source_path', 'source_modified', 'deleted_at']);
        });
    }
};
