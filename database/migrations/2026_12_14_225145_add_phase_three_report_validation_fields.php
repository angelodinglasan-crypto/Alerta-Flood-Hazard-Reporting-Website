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
            if (! Schema::hasColumn('incident_reports', 'submitted_severity_id')) {
                $table->unsignedTinyInteger('submitted_severity_id')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'recommended_danger_level_id')) {
                $table->unsignedTinyInteger('recommended_danger_level_id')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'danger_level_id')) {
                $table->unsignedTinyInteger('danger_level_id')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'survey_responses')) {
                $table->json('survey_responses')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'decision_reason')) {
                $table->text('decision_reason')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable();
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE incident_reports MODIFY submitted_severity_id TINYINT UNSIGNED NULL');
            DB::statement('ALTER TABLE incident_reports MODIFY recommended_danger_level_id TINYINT UNSIGNED NULL');
            DB::statement('ALTER TABLE incident_reports MODIFY danger_level_id TINYINT UNSIGNED NULL');

            foreach ([
                'incident_reports_submitted_severity_id_foreign',
                'incident_reports_recommended_danger_level_id_foreign',
                'incident_reports_danger_level_id_foreign',
            ] as $constraint) {
                $column = str_replace(['incident_reports_', '_foreign'], '', $constraint);
                $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
                    ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                    ->where('TABLE_NAME', 'incident_reports')
                    ->where('CONSTRAINT_NAME', $constraint)
                    ->exists();
                if (! $exists) {
                    DB::statement(
                        'ALTER TABLE incident_reports ADD CONSTRAINT '.$constraint
                        .' FOREIGN KEY ('.$column.') REFERENCES severity_levels(id)'
                    );
                }
            }

            $reviewConstraintExists = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', 'incident_reports')
                ->where('CONSTRAINT_NAME', 'incident_reports_reviewed_by_foreign')
                ->exists();
            if (! $reviewConstraintExists) {
                DB::statement(
                    'ALTER TABLE incident_reports ADD CONSTRAINT incident_reports_reviewed_by_foreign'
                    .' FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL'
                );
            }
        }

        DB::table('incident_reports')
            ->select(['id', 'severity_id'])
            ->whereNull('submitted_severity_id')
            ->orderBy('id')
            ->chunkById(500, function ($reports): void {
                foreach ($reports as $report) {
                    DB::table('incident_reports')
                        ->where('id', $report->id)
                        ->update([
                            'submitted_severity_id' => $report->severity_id,
                            'recommended_danger_level_id' => $report->severity_id,
                            'danger_level_id' => $report->severity_id,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_severity_id');
            $table->dropConstrainedForeignId('recommended_danger_level_id');
            $table->dropConstrainedForeignId('danger_level_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'survey_responses',
                'rejection_reason',
                'decision_reason',
                'reviewed_at',
            ]);
        });
    }
};
