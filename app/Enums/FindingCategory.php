<?php

namespace App\Enums;

enum FindingCategory: string
{
    case Bug = 'bug';
    case Uiux = 'uiux';
    case Security = 'security';
    case FeatureGap = 'feature_gap';
}
