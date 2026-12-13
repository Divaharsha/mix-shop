<?php

namespace App\Payments;

use RuntimeException;

/** A payment provider call failed (network, bad keys, provider error). Message is for logs, not shoppers. */
class PaymentException extends RuntimeException {}
