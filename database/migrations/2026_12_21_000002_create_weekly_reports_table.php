<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per week the report went out, so the daily job never sends twice.
        Schema::create('weekly_reports', function (Blueprint $table) {
            $table->id();
            $table->string('week', 7)->unique();
            $table->unsignedInteger('recipients');
            $table->unsignedInteger('open_count');
            $table->text('body');
            $table->timestamp('sent_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_reports');
    }
};
