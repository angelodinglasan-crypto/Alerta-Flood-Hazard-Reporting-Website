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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable();
            }
            if (! Schema::hasColumn('users', 'barangay')) {
                $table->string('barangay', 100)->nullable();
            }
            if (! Schema::hasColumn('users', 'application_status')) {
                $table->string('application_status', 20)->nullable()->index();
            }
            if (! Schema::hasColumn('users', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('users', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'superadmin_role_slot')) {
                $table->unsignedTinyInteger('superadmin_role_slot')
                    ->nullable()
                    ->virtualAs('CASE WHEN role_id = 4 THEN 1 ELSE NULL END');
            }
        });

        if (DB::getDriverName() !== 'sqlite'
            && Schema::hasColumn('users', 'superadmin_role_slot')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unique('superadmin_role_slot', 'users_superadmin_role_slot_unique');
            });
        }

        if (! Schema::hasTable('barangay_residents')) {
            Schema::create('barangay_residents', function (Blueprint $table): void {
                $table->id();
                $table->string('full_name', 150);
                $table->string('normalized_name', 160);
                $table->string('sitio', 100)->nullable();
                $table->string('contact_number', 20)->nullable();
                $table->string('normalized_contact', 20)->nullable();
                $table->string('source_file', 255)->nullable();
                $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['normalized_name', 'normalized_contact'], 'barangay_residents_name_contact_unique');
            });
        }

        Schema::table('incident_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('incident_reports', 'reporter_identity')) {
                $table->string('reporter_identity', 30)->default('guest');
            }
            if (! Schema::hasColumn('incident_reports', 'reporter_name')) {
                $table->string('reporter_name', 150)->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'reporter_phone')) {
                $table->string('reporter_phone', 20)->nullable();
            }
            if (! Schema::hasColumn('incident_reports', 'barangay_resident_id')) {
                $table->foreignId('barangay_resident_id')->nullable()
                    ->constrained('barangay_residents')
                    ->nullOnDelete();
            }
        });

        DB::table('users')
            ->whereNull('application_status')
            ->orderBy('id')
            ->chunkById(500, function ($users): void {
                foreach ($users as $user) {
                    $rejectionLog = DB::table('audit_logs')
                        ->where('entity_type', 'Account')
                        ->where('entity_id', $user->id)
                        ->where('action', 'Rejected user account')
                        ->latest('id')
                        ->first(['actor_id', 'created_at', 'new_values']);

                    $applicationStatus = $rejectionLog !== null
                        ? 'rejected'
                        : ($user->deleted_at !== null
                            ? 'archived'
                            : ($user->status === 'pending' ? 'pending' : 'approved'));

                    $decodedRejectionValues = $rejectionLog?->new_values === null
                        ? []
                        : json_decode((string) $rejectionLog->new_values, true, 512, JSON_THROW_ON_ERROR);
                    $rejectionValues = is_array($decodedRejectionValues) ? $decodedRejectionValues : [];

                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'application_status' => $applicationStatus,
                            'rejection_reason' => $rejectionValues['reason'] ?? null,
                            'reviewed_by' => $rejectionLog?->actor_id,
                            'reviewed_at' => $rejectionLog?->created_at,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('barangay_resident_id');
            $table->dropColumn(['reporter_identity', 'reporter_name', 'reporter_phone']);
        });

        Schema::dropIfExists('barangay_residents');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_superadmin_role_slot_unique');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex(['application_status']);
            $table->dropColumn([
                'address',
                'barangay',
                'application_status',
                'rejection_reason',
                'reviewed_at',
                'superadmin_role_slot',
            ]);
        });
    }
};
