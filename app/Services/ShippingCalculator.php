<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Store;

/**
 * Simulated shipping: a flat fee per store order.
 * Same province as the buyer = Rp10.000, otherwise Rp20.000.
 * Real courier rates are out of scope (see proposal section 1.3).
 */
class ShippingCalculator
{
    public const SAME_PROVINCE = 10000;
    public const OTHER_PROVINCE = 20000;

    public function fee(Store $store, ?Address $address): int
    {
        if (! $address) {
            return self::OTHER_PROVINCE; // Estimate until an address is chosen
        }

        return strcasecmp($store->province, $address->province) === 0
            ? self::SAME_PROVINCE
            : self::OTHER_PROVINCE;
    }
}
