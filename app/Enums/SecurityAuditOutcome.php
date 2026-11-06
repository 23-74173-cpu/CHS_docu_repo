<?php

namespace App\Enums;

enum SecurityAuditOutcome: string
{
    case Success = 'success';
    case Denied = 'denied';
    case Failure = 'failure';
}
