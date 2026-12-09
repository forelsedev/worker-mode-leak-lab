<?php

namespace App\Controller;

use App\Message\OrderPlaced;
use App\MessageHandler\OrderPlacedHandler;
use App\Service\AuditTrail;
use App\Service\CartBuffer;
use App\Service\CurrentCustomer;
use App\Service\DebugFlag;
use App\Service\GreetingService;
use App\Service\LocaleContext;
use App\Service\NotificationQueue;
use App\Service\PriceCatalog;
use App\Service\RequestCounter;
use App\Service\ShippingQuote;
use App\Service\TaxRates;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ShopController
{
    #[Route('/shop')]
    public function shop(
        Request $request,
        CurrentCustomer $customer,
        PriceCatalog $catalog,
        RequestCounter $counter,
        LocaleContext $locale,
        TaxRates $taxRates,
        AuditTrail $audit,
        NotificationQueue $notifications,
        ShippingQuote $shipping,
        DebugFlag $debug,
        GreetingService $greeting,
        CartBuffer $cart,
    ): JsonResponse {
        $who = $customer->get() ?? 'anonyme';
        $locale->fromHeader($request->headers->get('X-Locale'));
        $audit->record('consultation', $request->headers->get('X-Customer'));
        $price = $catalog->priceFor('TSHIRT', $who);
        $cart->add('TSHIRT', $price);

        return self::json([
            'client (CurrentCustomer)' => $who,
            'salutation (GreetingService, correct)' => $greeting->greet(),
            'prix TSHIRT (PriceCatalog)' => $price,
            'requêtes vues (RequestCounter)' => $counter->hit(),
            'langue (LocaleContext static)' => $locale->locale(),
            'TVA FR (TaxRates static locale)' => $taxRates->rate('FR'),
            'audit (AuditTrail reset incomplet)' => $audit->entries(),
            'notifications en attente (NotificationQueue)' => $notifications->push("vue par $who"),
            'livraison 33000 (ShippingQuote/trait)' => $shipping->quote('33000', $who),
            'debug (superglobale)' => $debug->enabled(),
            'panier (CartBuffer, correct)' => $cart->total(),
        ]);
    }

    private static function json(array $data): JsonResponse
    {
        return new JsonResponse($data)->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    #[Route('/order/{id}')]
    public function order(int $id, MessageBusInterface $bus, OrderPlacedHandler $handler): JsonResponse
    {
        $bus->dispatch(new OrderPlaced($id));

        return self::json(['journal du handler' => $handler->log]);
    }
}
