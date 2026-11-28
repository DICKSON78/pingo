<?php

namespace App\Contracts;

use App\Services\Sms\SmsDeliveryResult;

interface SmsGateway
{
    /**
     * Deliver a single SMS and report the outcome.
     */
    public function send(string $phoneNumber, string $body, ?string $senderName = null): SmsDeliveryResult;

    /**
     * Deliver an approved WhatsApp template to a single recipient.
     *
     * @param  array<int, string>  $templateParams
     */
    public function sendWhatsapp(string $phoneNumber, string $templateId, array $templateParams = []): SmsDeliveryResult;
}
