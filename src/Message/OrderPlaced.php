<?php

namespace App\Message;

final readonly class OrderPlaced
{
    public function __construct(public int $orderId)
    {
    }
}
