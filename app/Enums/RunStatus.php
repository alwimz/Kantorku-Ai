<?php

namespace App\Enums;

enum RunStatus: string
{
    case Running = 'running';
    case Success = 'success';
    case RateLimited = 'rate_limited';
    case AuthError = 'auth_error';
    case Failed = 'failed';
}
