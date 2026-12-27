<?php

namespace App\Enums;

enum FindingStatus: string
{
    case Open = 'open';
    case Fixed = 'fixed';
    case Verified = 'verified';
}
