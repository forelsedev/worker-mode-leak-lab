<?php

namespace App\MessageHandler;

use App\Message\OrderPlaced;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * FUITE n°6 : handler Messenger qui « déduplique » en mémoire.
 * Dans un worker (HTTP ou messenger:consume), la liste ne se vide jamais.
 */
#[AsMessageHandler]
final class OrderPlacedHandler
{
    private array $alreadySent = [];
    public array $log = [];

    public function __invoke(OrderPlaced $message): void
    {
        if (\in_array($message->orderId, $this->alreadySent, true)) {
            $this->log[] = "commande {$message->orderId} : mail NON envoyé (déjà vu)";

            return;
        }
        $this->alreadySent[] = $message->orderId;
        $this->log[] = "commande {$message->orderId} : mail envoyé";
    }
}
