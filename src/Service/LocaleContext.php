<?php

namespace App\Service;

/** FUITE n°4 : une propriété statique, remplie seulement si l'en-tête est là. */
class LocaleContext
{
    private static string $locale = 'fr';

    public function fromHeader(?string $header): void
    {
        if (null !== $header) {
            static::$locale = substr($header, 0, 2);
        }
    }

    public function locale(): string
    {
        return static::$locale;
    }
}
