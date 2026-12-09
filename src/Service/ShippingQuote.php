<?php

namespace App\Service;

class ShippingQuote
{
    use Memoizes;

    public function quote(string $zip, string $customer): string
    {
        // La clé oublie le client, comme dans PriceCatalog.
        return $this->remember($zip, fn () => "livraison offerte pour $customer");
    }
}
