<?php

namespace App\Service;

/** FUITE n°3 : un compteur incrémenté dans un service partagé. */
class RequestCounter
{
    private int $count = 0;

    public function hit(): int
    {
        return ++$this->count;
    }
}
