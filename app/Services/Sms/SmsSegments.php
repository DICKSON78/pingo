<?php

namespace App\Services\Sms;

final readonly class SmsSegments
{
    public function __construct(
        public string $encoding,
        public int $length,
        public int $segments,
        public int $charactersPerSegment,
    ) {}

    public function isUnicode(): bool
    {
        return $this->encoding === SmsSegmentCalculator::UNICODE;
    }

    /**
     * @return array{encoding: string, length: int, segments: int, characters_per_segment: int}
     */
    public function toArray(): array
    {
        return [
            'encoding' => $this->encoding,
            'length' => $this->length,
            'segments' => $this->segments,
            'characters_per_segment' => $this->charactersPerSegment,
        ];
    }
}
