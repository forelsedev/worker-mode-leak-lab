<?php

namespace App\Service;

/**
 * FUITE n°1 : l'utilisateur courant stocké dans une propriété d'un service partagé.
 * Rempli par un listener seulement quand l'en-tête est présent :
 * la requête suivante, anonyme, hérite du client précédent.
 */
class CurrentCustomer
{
    private ?string $name = null;

    public function set(string $name): void
    {
        $this->name = $name;
    }

    public function get(): ?string
    {
        return $this->name;
    }
}
