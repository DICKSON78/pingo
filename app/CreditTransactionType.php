<?php

namespace App;

enum CreditTransactionType: string
{
    case Purchase = 'purchase';
    case SmsSent = 'sms_sent';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
}
