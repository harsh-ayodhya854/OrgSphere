<?php

namespace App\Models\Central;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PlatformUser extends CentralModel implements AuthenticatableContract
{
    use Authenticatable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const CAPABILITY_DEVELOPER_CONSOLE = 'platform.developer_console.access';

    protected $table = 'platform_users';

    protected $fillable = [
        'display_name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    public function capabilities(): HasMany
    {
        return $this->hasMany(PlatformUserCapability::class, 'platform_user_id');
    }

    public function developerIdentity(): HasOne
    {
        return $this->hasOne(PlatformDeveloperIdentity::class, 'platform_user_id');
    }

    public function webauthnCredentials(): HasMany
    {
        return $this->hasMany(PlatformWebauthnCredential::class, 'platform_user_id');
    }

    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(PlatformRecoveryCode::class, 'platform_user_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuperAdmin(): bool
    {
        return $this->isActive() && $this->platform_role === self::ROLE_SUPER_ADMIN;
    }

    public function hasCapability(string $capability): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        return $this->capabilities()
            ->where('capability', $capability)
            ->where('status', 'active')
            ->exists();
    }

    public function hasActiveDeveloperDesignation(): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        return $this->developerIdentity()
            ->where('status', 'active')
            ->exists();
    }

    public function isDeveloper(): bool
    {
        return $this->isSuperAdmin()
            && $this->hasCapability(self::CAPABILITY_DEVELOPER_CONSOLE)
            && $this->hasActiveDeveloperDesignation();
    }

    public function requiresWebAuthn(): bool
    {
        return $this->hasCapability(self::CAPABILITY_DEVELOPER_CONSOLE)
            || $this->hasActiveDeveloperDesignation();
    }
}
