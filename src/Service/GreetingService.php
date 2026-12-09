<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

/** CAS CORRECT n°1 : aucun état, on relit la requête courante à chaque appel. */
final readonly class GreetingService
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function greet(): string
    {
        $name = $this->requestStack->getCurrentRequest()?->headers->get('X-Customer');

        return null === $name ? 'Bonjour visiteur' : "Bonjour $name";
    }
}
