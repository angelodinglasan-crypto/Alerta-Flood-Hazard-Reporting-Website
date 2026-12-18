<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->smallInteger('purok_id')->unsigned()->nullable()->change();
            $table->string('landmark', 255)->nullable()->after('purok_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('incident_reports')->whereNull('purok_id')->exists()) {
            throw new RuntimeException('Cannot make incident report Purok values required while reports have no assigned Purok.');
        }

        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropColumn('landmark');
            $table->smallInteger('purok_id')->unsigned()->nullable(false)->change();
        });
    }
};
