<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('fixture_second')->create('fixture_second_rows', function (Blueprint $table) {
            $table->id();
            $table->string('label', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('fixture_second')->dropIfExists('fixture_second_rows');
    }
};
