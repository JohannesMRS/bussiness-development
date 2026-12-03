<?php

namespace App\Services\Shipping;

use RuntimeException;

/**
 * The shipping provider could not be reached or returned something unusable.
 */
class ShippingUnavailableException extends RuntimeException {}
