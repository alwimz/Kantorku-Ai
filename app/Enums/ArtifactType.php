<?php

namespace App\Enums;

enum ArtifactType: string
{
    case Prd = 'prd';
    case UiuxSpec = 'uiux_spec';
    case ScreenshotDesktop = 'screenshot_desktop';
    case ScreenshotMobile = 'screenshot_mobile';
    case TestReport = 'test_report';
    case SecurityReport = 'security_report';
    case BriefAttachment = 'brief_attachment';
    case RevisionAttachment = 'revision_attachment';
    case VideoUgc = 'video_ugc';

    public function label(): string
    {
        return match ($this) {
            self::Prd => 'Dokumen PRD',
            self::UiuxSpec => 'Spesifikasi UI/UX',
            self::ScreenshotDesktop => 'Screenshot Desktop',
            self::ScreenshotMobile => 'Screenshot Mobile',
            self::TestReport => 'Laporan QA Test',
            self::SecurityReport => 'Laporan Audit Keamanan',
            self::BriefAttachment => 'Lampiran Brief',
            self::RevisionAttachment => 'Lampiran Revisi',
            self::VideoUgc => 'Video Studio (MP4)',
        };
    }
}
