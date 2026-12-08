<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformDeveloperIdentity extends CentralModel
{
    public const SINGLETON_KEY = 'developer';

    protected $table = 'platform_developer_identity';

    protected $primaryKey = 'singleton_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'singleton_key',
        'platform_user_id',
        'status',
        'designated_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'designated_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PlatformUser::class, 'platform_user_id');
    }
}
