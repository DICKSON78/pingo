<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Gateway
    |--------------------------------------------------------------------------
    |
    | The gateway used to deliver messages. Add more drivers here as the
    | application grows, then select one with the SMS_GATEWAY env variable.
    |
    */

    'default' => env('SMS_GATEWAY', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Pricing
    |--------------------------------------------------------------------------
    |
    | Credits charged per recipient for a single message. Failed deliveries
    | are refunded automatically by the send job.
    |
    */

    'credits_per_sms' => 1,

    'gateways' => [

        'log' => [
            'failure_rate' => env('SMS_LOG_FAILURE_RATE', 0),
        ],

    ],

];
