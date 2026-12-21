<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixture_events', function (Blueprint $table) {
            $table->string('reporting_label', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fixture_events', function (Blueprint $table) {
            $table->dropColumn('reporting_label');
        });
    }
};
