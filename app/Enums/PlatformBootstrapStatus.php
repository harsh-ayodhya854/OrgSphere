<?php

namespace App\Enums;

enum PlatformBootstrapStatus: string
{
    case Uninitialized = 'uninitialized';
    case InProgress = 'in_progress';
    case FailedRecoverable = 'failed_recoverable';
    case Initialized = 'initialized';
}
