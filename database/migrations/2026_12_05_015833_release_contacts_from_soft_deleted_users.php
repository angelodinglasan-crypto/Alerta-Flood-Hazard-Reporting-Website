<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('deleted_at')
            ->where(function (Builder $query): void {
                $query->whereNotNull('phone')
                    ->orWhere(function (Builder $query): void {
                        $query->whereNotNull('email')
                            ->where('email', 'not like', '%@invalid.invalid');
                    });
            })
            ->orderBy('id')
            ->chunkById(100, function (Collection $users): void {
                foreach ($users as $user) {
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'email' => 'deleted-account-'.$user->id.'@invalid.invalid',
                            'phone' => null,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // A released email or phone number may already belong to a new account.
    }
};
