<?php

namespace App\Controller;

use App\Service\RequestCounter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CounterController
{
    public function __construct(private RequestCounter $counter)
    {
    }

    #[Route('/counter')]
    public function __invoke(): Response
    {
        return new Response((string) $this->counter->hit());
    }
}
