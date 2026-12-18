<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $archivedUsers = DB::table('users')
                ->where('status', 'suspended')
                ->where('application_status', 'archived')
                ->where(function (Builder $query): void {
                    $query->where('email', 'not like', '%@invalid.invalid')
                        ->orWhereNotNull('phone');
                })
                ->orderBy('id')
                ->get(['id', 'email', 'phone']);

            foreach ($archivedUsers as $user) {
                $archiveLog = DB::table('audit_logs')
                    ->where('entity_type', 'Account')
                    ->where('entity_id', $user->id)
                    ->where('action', 'Archived suspended user account')
                    ->orderByDesc('id')
                    ->first();

                if ($archiveLog === null) {
                    continue;
                }

                $oldValues = $archiveLog->old_values === null
                    ? []
                    : json_decode((string) $archiveLog->old_values, true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($oldValues)) {
                    throw new \UnexpectedValueException('Archived account audit values must be a JSON object.');
                }

                if ($user->email !== null && ! str_ends_with($user->email, '@invalid.invalid')) {
                    $oldValues['email'] = $user->email;
                }
                if ($user->phone !== null) {
                    $oldValues['phone'] = $user->phone;
                }

                $releasedEmail = 'archived-account-'.$user->id.'@invalid.invalid';
                $newValues = $archiveLog->new_values === null
                    ? []
                    : json_decode((string) $archiveLog->new_values, true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($newValues)) {
                    throw new \UnexpectedValueException('Archived account audit values must be a JSON object.');
                }

                $newValues['email'] = $releasedEmail;
                $newValues['phone'] = null;

                DB::table('audit_logs')
                    ->where('id', $archiveLog->id)
                    ->update([
                        'old_values' => json_encode($oldValues, JSON_THROW_ON_ERROR),
                        'new_values' => json_encode($newValues, JSON_THROW_ON_ERROR),
                    ]);

                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'email' => $releasedEmail,
                        'phone' => null,
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // A released email may already belong to a new account, so restoring it is unsafe.
    }
};
