<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('advisory_target_teams', function (Blueprint $table): void {
            $table->unsignedBigInteger('advisory_id');
            $table->unsignedInteger('team_id');
            $table->timestamps();

            $table->primary(['advisory_id', 'team_id'], 'pk_advisory_target_teams');
            $table->index('team_id', 'idx_advisory_target_teams_team');
            $table->foreign('advisory_id', 'fk_advisory_target_teams_advisory')
                ->references('id')
                ->on('advisories')
                ->cascadeOnDelete();
            $table->foreign('team_id', 'fk_advisory_target_teams_team')
                ->references('id')
                ->on('responder_teams')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('advisory_target_teams');
    }
};
