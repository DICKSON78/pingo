<?php

namespace Tests\Unit;

use App\Services\Sms\SmsSegmentCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SmsSegmentCalculatorTest extends TestCase
{
    /**
     * @return array<string, array{string, string, int, int}>
     */
    public static function vectors(): array
    {
        return [
            'empty' => ['', 'text', 0, 0],
            'plain 1 char' => ['a', 'text', 1, 1],
            'plain 160' => [str_repeat('a', 160), 'text', 160, 1],
            'plain 161' => [str_repeat('a', 161), 'text', 161, 2],
            'plain 306' => [str_repeat('a', 306), 'text', 306, 2],
            'plain 307' => [str_repeat('a', 307), 'text', 307, 3],
            'plain 475' => [str_repeat('a', 475), 'text', 475, 4],
            'plain 1600' => [str_repeat('a', 1600), 'text', 1600, 11],
            'ascii symbols stay plain' => [str_repeat('{', 160), 'text', 160, 1],
            'unicode 70' => [str_repeat('é', 70), 'unicode', 70, 1],
            'unicode 71' => [str_repeat('é', 71), 'unicode', 71, 2],
            'unicode 126' => [str_repeat('é', 126), 'unicode', 126, 2],
            'unicode 127' => [str_repeat('é', 127), 'unicode', 127, 3],
            'emoji counts as two' => [str_repeat('a', 68).'😀', 'unicode', 70, 1],
            'emoji pushes to two parts' => [str_repeat('a', 69).'😀', 'unicode', 71, 2],
            'one unicode character switches the whole message' => [str_repeat('a', 159).'é', 'unicode', 160, 3],
            'swahili plain text' => ['Habari, ujumbe wako uko tayari.', 'text', 31, 1],
        ];
    }

    #[DataProvider('vectors')]
    public function test_segments_match_the_providers_billing(string $body, string $encoding, int $length, int $segments): void
    {
        $result = (new SmsSegmentCalculator)->calculate($body);

        $this->assertSame($encoding, $result->encoding);
        $this->assertSame($length, $result->length);
        $this->assertSame($segments, $result->segments);
    }
}
