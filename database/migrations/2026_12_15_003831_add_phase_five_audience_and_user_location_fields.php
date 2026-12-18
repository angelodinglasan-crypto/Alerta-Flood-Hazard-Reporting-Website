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
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'sitio')) {
                    $table->string('sitio', 100)->nullable()->after('barangay');
                }

                if (! Schema::hasColumn('users', 'purok_id')) {
                    $table->unsignedSmallInteger('purok_id')->nullable()->after('sitio');
                }
            });
        }

        if (Schema::hasTable('advisories')) {
            Schema::table('advisories', function (Blueprint $table): void {
                if (! Schema::hasColumn('advisories', 'audience_type')) {
                    $table->string('audience_type', 20)->nullable()->after('audience_role_id');
                }

                if (! Schema::hasColumn('advisories', 'audience_barangay')) {
                    $table->string('audience_barangay', 150)->nullable()->after('audience_type');
                }

                if (! Schema::hasColumn('advisories', 'audience_sitio')) {
                    $table->string('audience_sitio', 100)->nullable()->after('audience_barangay');
                }

                if (! Schema::hasColumn('advisories', 'archived_at')) {
                    $table->timestamp('archived_at')->nullable()->after('sent_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('advisories')) {
            Schema::table('advisories', function (Blueprint $table): void {
                $columns = [];

                foreach (['audience_type', 'audience_barangay', 'audience_sitio', 'archived_at'] as $column) {
                    if (Schema::hasColumn('advisories', $column)) {
                        $columns[] = $column;
                    }
                }

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasColumn('users', 'purok_id')) {
                    $table->dropColumn('purok_id');
                }

                if (Schema::hasColumn('users', 'sitio')) {
                    $table->dropColumn('sitio');
                }
            });
        }
    }
};
