<?php

namespace App\Service;

use Symfony\Contracts\Service\ResetInterface;

/**
 * FUITE n°7 : ResetInterface implémentée… à moitié.
 * reset() vide $entries mais oublie $actor.
 */
class AuditTrail implements ResetInterface
{
    private array $entries = [];
    private ?string $actor = null;

    public function record(string $event, ?string $actor = null): void
    {
        if (null !== $actor) {
            $this->actor = $actor;
        }
        $this->entries[] = \sprintf('%s par %s', $event, $this->actor ?? 'anonyme');
    }

    public function entries(): array
    {
        return $this->entries;
    }

    public function reset(): void
    {
        $this->entries = [];
    }
}
