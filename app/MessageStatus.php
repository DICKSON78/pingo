<?php

namespace App;

enum MessageStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Queued = 'queued';
    case Processing = 'processing';
    case Sent = 'sent';
    case PartiallyFailed = 'partially_failed';
    case Failed = 'failed';

    /**
     * A human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Queued => 'Queued',
            self::Processing => 'Processing',
            self::Sent => 'Sent',
            self::PartiallyFailed => 'Partially sent',
            self::Failed => 'Failed',
        };
    }
}
