<?php

namespace App\Enums;

enum ProjectTargetType: string
{
    case WebOnly = 'web_only';
    case WebFrontendOnly = 'web_frontend_only';
    case MobileOnly = 'mobile_only';
    case FullstackWebMobile = 'fullstack_web_mobile';
    case Game = 'game';
    case VideoUgc = 'video_ugc';

    public function label(): string
    {
        return match ($this) {
            self::WebOnly => 'Website (Frontend & Admin)',
            self::WebFrontendOnly => 'Website Only (Landing / Frontend Saja)',
            self::MobileOnly => 'Mobile App Only',
            self::FullstackWebMobile => 'Fullstack Website & Mobile',
            self::Game => 'Game Interaktif 2D / 3D',
            self::VideoUgc => 'Video Affiliate UGC',
        };
    }

    public function isWebsiteOnly(): bool
    {
        return in_array($this, [self::WebOnly, self::WebFrontendOnly], true);
    }

    public function isGame(): bool
    {
        return $this === self::Game;
    }
}
