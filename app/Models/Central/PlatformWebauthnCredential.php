<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformWebauthnCredential extends CentralModel
{
    public const KIND_PRIMARY = 'primary';

    public const KIND_BACKUP = 'backup';

    protected $table = 'platform_webauthn_credentials';

    protected $fillable = [
        'platform_user_id',
        'credential_id_hash',
        'credential_id',
        'public_key',
        'sign_count',
        'aaguid',
        'attestation_type',
        'credential_kind',
        'label',
        'backup_eligible',
        'backup_state',
        'transports',
        'status',
        'last_used_at',
        'revoked_at',
    ];

    protected $hidden = [
        'public_key',
        'credential_id',
    ];

    protected function casts(): array
    {
        return [
            'sign_count' => 'integer',
            'backup_eligible' => 'boolean',
            'backup_state' => 'boolean',
            'transports' => 'array',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'platform_user_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
