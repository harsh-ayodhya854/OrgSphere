<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformRecoveryCode extends CentralModel
{
    public $timestamps = false;

    protected $table = 'platform_recovery_codes';

    protected $fillable = [
        'platform_user_id',
        'code_hash',
        'used_at',
        'expires_at',
        'created_at',
    ];

    protected $hidden = [
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'platform_user_id');
    }
}
