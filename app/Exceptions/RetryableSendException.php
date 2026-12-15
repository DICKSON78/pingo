<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The provider was busy, unreachable or failed on its side; the batch is retried later
 * with the same idempotency key.
 */
class RetryableSendException extends RuntimeException {}
