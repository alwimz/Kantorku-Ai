<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Queued = 'queued';
    case Planning = 'planning';
    case Designing = 'designing';
    case Building = 'building';
    case Auditing = 'auditing';
    case NeedsRevision = 'needs_revision';
    case ReadyForReview = 'ready_for_review';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Planning => 'Planning (PM)',
            self::Designing => 'Designing (UI/UX)',
            self::Building => 'Building',
            self::Auditing => 'Auditing (QA & Security)',
            self::NeedsRevision => 'Needs Revision',
            self::ReadyForReview => 'Ready for Review',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }

    public function labelForFloor(int $floor): string
    {
        if ($floor !== 2) {
            return $this->label();
        }

        return match ($this) {
            self::Planning => 'Riset Produk & Hook Viral',
            self::Designing => 'Naskah UGC & Rencana Visual 9:16',
            self::Building => 'Produksi Video & Visual 9:16',
            self::Auditing => 'Review Video & QC (Tari & Nadia)',
            self::NeedsRevision => 'Perbaikan Video / Konten',
            default => $this->label(),
        };
    }
}
