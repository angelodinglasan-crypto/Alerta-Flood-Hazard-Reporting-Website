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
            $rejectedUsers = DB::table('users')
                ->where('users.status', 'suspended')
                ->whereNull('users.deleted_at')
                ->whereExists(function (Builder $query): void {
                    $query->selectRaw('1')
                        ->from('audit_logs')
                        ->whereColumn('audit_logs.entity_id', 'users.id')
                        ->where('audit_logs.entity_type', 'Account')
                        ->where('audit_logs.action', 'Rejected user account');
                })
                ->orderBy('users.id')
                ->get(['users.id', 'users.email', 'users.phone']);

            foreach ($rejectedUsers as $user) {
                $rejectionLog = DB::table('audit_logs')
                    ->where('entity_type', 'Account')
                    ->where('entity_id', $user->id)
                    ->where('action', 'Rejected user account')
                    ->orderByDesc('id')
                    ->first();

                if ($rejectionLog === null) {
                    continue;
                }

                $oldValues = $rejectionLog->old_values === null
                    ? []
                    : json_decode((string) $rejectionLog->old_values, true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($oldValues)) {
                    throw new \UnexpectedValueException('Rejected account audit values must be a JSON object.');
                }

                $oldValues['email'] = $user->email;
                $oldValues['phone'] = $user->phone;

                DB::table('audit_logs')
                    ->where('id', $rejectionLog->id)
                    ->update(['old_values' => json_encode($oldValues, JSON_THROW_ON_ERROR)]);

                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'email' => 'rejected-account-'.$user->id.'@invalid.invalid',
                        'phone' => null,
                        'deleted_at' => now(),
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
