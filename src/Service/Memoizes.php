<?php

namespace App\Service;

/** FUITE n°9 (cachée) : l'état vit dans un trait, pas dans la classe. */
trait Memoizes
{
    private array $memo = [];

    private function remember(string $key, callable $compute): mixed
    {
        return $this->memo[$key] ??= $compute();
    }
}
