<?php

namespace App\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    /**
     * Tell Laravel the exact name of the password column.
     * This stops it from trying to update a column named 'password'.
     */
    protected $authPasswordName = 'password_hash';

    protected $guarded = [];

    protected $hidden = [
        'password_hash',
        'national_id_path',
        'remember_token',
    ];

    /**
     * Automatically hash the password when saving.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'password_hash' => 'hashed',
            'email_opt_in' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function hasRole(int|string $roleId): bool
    {
        return (int) $this->role_id === (int) $roleId;
    }

    public function preferredLocale(): string
    {
        return in_array($this->preferred_language, ['en', 'fil'], true)
            ? $this->preferred_language
            : config('app.locale');
    }
}
