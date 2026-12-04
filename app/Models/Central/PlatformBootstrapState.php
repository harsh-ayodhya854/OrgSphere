<?php

namespace App\Models\Central;

use App\Enums\PlatformBootstrapStatus;

class PlatformBootstrapState extends CentralModel
{
    protected $table = 'platform_bootstrap_state';

    protected $primaryKey = 'state_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'status' => PlatformBootstrapStatus::class,
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }
}
