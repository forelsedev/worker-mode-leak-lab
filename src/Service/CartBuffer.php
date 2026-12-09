<?php

namespace App\Service;

use Symfony\Contracts\Service\ResetInterface;

/** CAS CORRECT n°2 : un état par requête, entièrement remis à zéro. */
class CartBuffer implements ResetInterface
{
    private array $lines = [];
    private float $total = 0.0;

    public function add(string $sku, float $price): void
    {
        $this->lines[] = $sku;
        $this->total += $price;
    }

    public function total(): float
    {
        return $this->total;
    }

    public function reset(): void
    {
        $this->lines = [];
        $this->total = 0.0;
    }
}
