<?php

namespace App\EventListener;

use App\Service\CurrentCustomer;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

#[AsEventListener]
final class CustomerListener
{
    public function __construct(private CurrentCustomer $currentCustomer)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $customer = $event->getRequest()->headers->get('X-Customer');
        if (null !== $customer) {
            $this->currentCustomer->set($customer);
        }
    }
}
