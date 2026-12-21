<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Fails on purpose: the table does not exist (N6).
    public function up(): void
    {
        Schema::table('fixture_missing_table', function (Blueprint $table) {
            $table->string('never');
        });
    }

    public function down(): void
    {
        //
    }
};
