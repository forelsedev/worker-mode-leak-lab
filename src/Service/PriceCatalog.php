<?php

namespace App\Service;

/**
 * FUITE n°2 : cache mémoire « pour gagner du temps ».
 * La clé oublie le client : la remise du premier client est servie à tout le monde,
 * et le tableau grossit tant que le worker vit.
 */
class PriceCatalog
{
    private array $cache = [];

    public function priceFor(string $sku, string $customer): float
    {
        if (!isset($this->cache[$sku])) {
            $base = 100.0;
            $discount = \in_array($customer, ['alice'], true) ? 0.2 : 0.0;
            $this->cache[$sku] = $base * (1 - $discount);
        }

        return $this->cache[$sku];
    }
}
