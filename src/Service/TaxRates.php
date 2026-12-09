<?php

namespace App\Service;

/**
 * Cas limite n°5 : variable statique locale (chargement paresseux).
 * Ici c'est volontaire et sans danger (taux fixes), mais c'est le même
 * mécanisme qu'une fuite : un bon test pour voir ce que dit l'outil.
 */
class TaxRates
{
    public function rate(string $country): float
    {
        static $rates = null;
        $rates ??= ['FR' => 0.20, 'DE' => 0.19, 'ES' => 0.21];

        return $rates[$country] ?? 0.20;
    }
}
