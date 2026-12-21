<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The neighborhood of the walk, for the public panel and the weekly report.
// Null for audits created before the field existed; those stay out of both.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->string('neighborhood', 80)->nullable()->after('area_name');
            $table->index('neighborhood');
        });
    }

    public function down(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->dropIndex(['neighborhood']);
            $table->dropColumn('neighborhood');
        });
    }
};
