<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformUserCapability extends CentralModel
{
    protected $table = 'platform_user_capabilities';

    protected $fillable = [
        'platform_user_id',
        'capability',
        'status',
        'granted_by_platform_user_id',
        'granted_at',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'platform_user_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'granted_by_platform_user_id');
    }
}
