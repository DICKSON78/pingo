<?php

namespace App;

/**
 * Where one recipient's message is. Statuses only ever move forward (see rank()), so a
 * late or repeated delivery report can never undo a final result.
 */
enum RecipientStatus: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Unknown = 'unknown';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Undelivered = 'undelivered';
    case Failed = 'failed';

    public function rank(): int
    {
        return match ($this) {
            self::Pending => 0,
            self::Sending => 1,
            self::Unknown => 2,
            self::Sent => 3,
            self::Delivered, self::Undelivered, self::Failed => 4,
        };
    }

    public function isFinal(): bool
    {
        return $this->rank() === 4;
    }

    /**
     * Statuses a recipient may move from to reach this one.
     *
     * @return array<int, string>
     */
    public function earlierStatusValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->rank() < $this->rank()),
        ));
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Queued',
            self::Sending => 'Sending',
            self::Unknown => 'Awaiting confirmation',
            self::Sent => 'Sent',
            self::Delivered => 'Delivered',
            self::Undelivered => 'Undelivered',
            self::Failed => 'Failed',
        };
    }
}
