<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * No personal data: an audit has no names and no accounts, and a point
 * only stores a place, a category and a short note. Whoever holds the
 * secret edit link can change an audit; only a SHA-256 hash of it is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('area_name', 120);
            $table->dateTime('walked_at');
            $table->string('walk_type', 10)->default('group');
            $table->unsignedTinyInteger('participants');
            $table->foreignUuid('previous_id')->nullable()->constrained('audits');
            $table->char('edit_key_hash', 64);
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('points', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('audit_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->unsignedTinyInteger('severity');
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('reference', 200)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points');
        Schema::dropIfExists('audits');
    }
};
