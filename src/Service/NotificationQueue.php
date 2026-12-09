<?php

namespace App\Service;

/**
 * FUITE n°8 (cachée) : pas d'affectation à $this->..., seulement un appel
 * de méthode sur un objet gardé en propriété. L'état fuit quand même.
 */
class NotificationQueue
{
    private \ArrayObject $pending;

    public function __construct()
    {
        $this->pending = new \ArrayObject();
    }

    public function push(string $notification): int
    {
        $this->pending->append($notification);

        return \count($this->pending);
    }
}
