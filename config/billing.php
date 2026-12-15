<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Metered Pricing
    |--------------------------------------------------------------------------
    |
    | When on, SMS is charged per billed part (segment), and OTP, voice OTP and
    | voice call-outs are charged from the customer's credits using the rates in
    | the channel_rates table. When off, every message costs one credit per
    | recipient and OTP and voice are not charged, as before. Turn it on once
    | customers have been told about the pricing change.
    |
    */

    'metered' => (bool) env('BILLING_METERED', false),

    /*
    |--------------------------------------------------------------------------
    | Allowed Destinations
    |--------------------------------------------------------------------------
    |
    | Country calling codes that SMS and OTP may be sent to. Anything else is
    | refused, which also blocks SMS-pumping fraud to premium destinations.
    | The provider only places voice calls to Tanzanian numbers.
    |
    */

    'allowed_country_codes' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ALLOWED_COUNTRY_CODES', '254,255,256')),
    ))),

    'voice_country_codes' => ['255'],

    /*
    |--------------------------------------------------------------------------
    | Voice Call Estimates
    |--------------------------------------------------------------------------
    |
    | A call-out holds enough credits for the longest likely call before it
    | starts, then refunds what was not used once the provider reports how
    | long each call lasted. Calls are charged per started block of seconds.
    |
    */

    'voice' => [
        'spoken_characters_per_second' => 8,
        'overhead_seconds' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | OTP Destination Limits
    |--------------------------------------------------------------------------
    |
    | Caps on how many passcodes one account may send to the same number,
    | on top of the per-account request rate limit.
    |
    */

    'otp_per_destination' => [
        'per_ten_minutes' => 3,
        'per_day' => 10,
    ],

];
