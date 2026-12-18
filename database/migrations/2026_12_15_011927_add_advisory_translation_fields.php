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
        Schema::table('advisories', function (Blueprint $table) {
            if (! Schema::hasColumn('advisories', 'original_language')) {
                $table->enum('original_language', ['en', 'fil'])->nullable()->after('body_fil');
            }
            if (! Schema::hasColumn('advisories', 'original_title')) {
                $table->string('original_title', 200)->nullable()->after('original_language');
            }
            if (! Schema::hasColumn('advisories', 'original_message')) {
                $table->text('original_message')->nullable()->after('original_title');
            }
            if (! Schema::hasColumn('advisories', 'translation_status')) {
                $table->string('translation_status', 20)->nullable()->after('original_message');
            }
            if (! Schema::hasColumn('advisories', 'translation_error')) {
                $table->string('translation_error', 500)->nullable()->after('translation_status');
            }
            if (! Schema::hasColumn('advisories', 'translation_reviewed_at')) {
                $table->timestamp('translation_reviewed_at')->nullable()->after('translation_error');
            }
        });

        DB::table('advisories')
            ->where('audience_type', 'purok')
            ->whereNull('archived_at')
            ->update([
                'archived_at' => now(),
                'updated_at' => now(),
            ]);

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advisories', function (Blueprint $table) {
            //
        });
    }
};
