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
        Schema::table('incident_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('incident_reports', 'affected_individuals')) {
                $table->unsignedInteger('affected_individuals')->default(0);
            }
            if (! Schema::hasColumn('incident_reports', 'medical_assistance_required')) {
                $table->boolean('medical_assistance_required')->default(false);
            }
            if (! Schema::hasColumn('incident_reports', 'evacuation_required')) {
                $table->boolean('evacuation_required')->default(false);
            }
        });

        if (DB::getDriverName() === 'mysql' && Schema::hasTable('operational_pins')) {
            DB::statement('ALTER TABLE operational_pins MODIFY team_id INT UNSIGNED NULL');
        }

        if (! Schema::hasTable('responder_field_reports')) {
            Schema::create('responder_field_reports', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('dispatch_id')->constrained('dispatches')->cascadeOnDelete();
                $table->foreignId('incident_report_id')->constrained('incident_reports')->cascadeOnDelete();
                $table->foreignId('responder_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('team_id');
                $table->text('actual_conditions');
                $table->unsignedSmallInteger('confirmed_hazard_type_id')->nullable();
                $table->unsignedTinyInteger('verified_severity_id')->nullable();
                $table->unsignedInteger('affected_individuals')->default(0);
                $table->boolean('evacuation_required')->default(false);
                $table->boolean('medical_assistance_required')->default(false);
                $table->text('other_observations')->nullable();
                $table->enum('operation_status', ['ongoing', 'resolved'])->default('ongoing');
                $table->timestamps();

                $table->index(['incident_report_id', 'operation_status'], 'idx_field_report_incident_status');
                $table->index(['team_id', 'created_at'], 'idx_field_report_team_created');
                $table->foreign('team_id')->references('id')->on('responder_teams')->cascadeOnDelete();
                $table->foreign('confirmed_hazard_type_id')->references('id')->on('hazard_types')->nullOnDelete();
                $table->foreign('verified_severity_id')->references('id')->on('severity_levels')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('responder_field_report_photos')) {
            Schema::create('responder_field_report_photos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('field_report_id')->constrained('responder_field_reports')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('file_path', 500);
                $table->string('mime_type', 100);
                $table->unsignedInteger('file_size_bytes');
                $table->timestamps();
                $table->index(['field_report_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('operational_pins')) {
            Schema::create('operational_pins', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('team_id')->nullable();
                $table->foreignId('incident_report_id')->nullable()->constrained('incident_reports')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->enum('pin_type', ['hazard', 'evacuation', 'checkpoint', 'medical', 'other'])->default('other');
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->enum('status', ['active', 'resolved', 'archived'])->default('active');
                $table->timestamps();
                $table->softDeletes();
                $table->foreign('team_id')->references('id')->on('responder_teams')->nullOnDelete();
                $table->index(['team_id', 'status', 'deleted_at'], 'idx_operational_pin_team_status');
                $table->index(['incident_report_id', 'status'], 'idx_operational_pin_incident_status');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            $teamConstraint = 'operational_pins_team_id_foreign';
            $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', 'operational_pins')
                ->where('CONSTRAINT_NAME', $teamConstraint)
                ->exists();
            if (! $exists) {
                DB::statement(
                    'ALTER TABLE operational_pins ADD CONSTRAINT '.$teamConstraint
                    .' FOREIGN KEY (team_id) REFERENCES responder_teams(id) ON DELETE SET NULL'
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operational_pins');
        Schema::dropIfExists('responder_field_report_photos');
        Schema::dropIfExists('responder_field_reports');

        Schema::table('incident_reports', function (Blueprint $table): void {
            $table->dropColumn(['affected_individuals', 'medical_assistance_required', 'evacuation_required']);
        });
    }
};
