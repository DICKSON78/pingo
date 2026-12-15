/**
 * Counts billed SMS parts the way the provider bills them.
 * Mirrors app/Services/Sms/SmsSegmentCalculator.php; keep the two in step.
 *
 * Plain text (ASCII): 160 characters for one part, then 153 per part.
 * Anything else switches the whole message to Unicode: 70, then 63 per part,
 * counted in UTF-16 code units (an emoji counts as 2).
 */
export function smsSegments(body = '') {
    const text = body ?? '';
    const isUnicode = /[^\x00-\x7F]/.test(text);
    const length = text.length;
    const [singleLimit, partLimit] = isUnicode ? [70, 63] : [160, 153];

    let segments = 0;
    if (length > 0) {
        segments = length <= singleLimit ? 1 : Math.ceil(length / partLimit);
    }

    const charactersPerSegment = segments > 1 ? partLimit : singleLimit;
    const remaining = segments === 0 ? singleLimit : segments * charactersPerSegment - length;

    return {
        encoding: isUnicode ? 'unicode' : 'text',
        length,
        segments,
        charactersPerSegment,
        remaining,
    };
}
