<?php

namespace App\Service;

/** Cas n°10 : superglobale lue directement au lieu de passer par la Request. */
class DebugFlag
{
    public function enabled(): bool
    {
        return isset($_SERVER['HTTP_X_DEBUG']);
    }
}
