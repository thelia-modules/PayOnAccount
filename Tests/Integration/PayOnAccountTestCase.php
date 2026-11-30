<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace PayOnAccount\Tests\Integration;

use PayOnAccount\Tests\ActivatesPayOnAccount;
use Thelia\Domain\Module\Payment\PaymentModuleService;
use Thelia\Domain\Order\OrderFacade;
use Thelia\Model\Cart;
use Thelia\Model\Customer;
use Thelia\Model\Module;
use Thelia\Model\ModuleQuery;
use Thelia\Model\Order;
use Thelia\Model\OrderQuery;
use Thelia\Model\OrderStatusQuery;
use Thelia\Tests\Integration\Credit\OnAccountCheckoutTestCase;

/**
 * What the tests of the module share: the real module, activated in the test database, in the
 * place of the double of the core, and the checkout helpers of the core tests (customer with
 * trade terms, cart ready to be ordered, placement).
 */
abstract class PayOnAccountTestCase extends OnAccountCheckoutTestCase
{
    use ActivatesPayOnAccount;

    protected function onAccountModule(): Module
    {
        return ModuleQuery::create()->findOneByCode('PayOnAccount') ?? throw new \RuntimeException('PayOnAccount is not activated.');
    }

    /**
     * @return list<int> the ids of the payment modules offered to the customer signed in
     */
    protected function offeredModuleIds(): array
    {
        $this->resetMemos();

        return array_values(array_map(
            static fn ($module): int => (int) $module->getId(),
            array_filter($this->getService(PaymentModuleService::class)->getPaymentModules(), static fn ($module): bool => true === $module->getValid()),
        ));
    }

    protected function placeOnAccount(Cart $cart, Customer $buyer): Order
    {
        $this->resetMemos();

        return $this->getService(OrderFacade::class)->createOrder(
            $this->dispatcher,
            $this->sessionOrder()->setPaymentModuleId($this->onAccountModule()->getId()),
            $this->fixtures->currency(),
            $this->fixtures->lang(),
            $cart,
            $buyer,
            useOrderDefinedAddresses: true,
            recordConsentAnswers: false,
        );
    }

    protected function stored(Order $order): Order
    {
        return OrderQuery::create()->findPk($order->getId()) ?? throw new \LogicException('Stored.');
    }

    protected function notPaidStatusId(): int
    {
        return (int) OrderStatusQuery::getNotPaidStatus()?->getId();
    }

    private function resetMemos(): void
    {
        $this->getService(\Thelia\Domain\Credit\Service\OutstandingCalculator::class)->reset();
        $this->getService(\Thelia\Domain\TradeTerms\TradeTermsResolver::class)->reset();
    }
}
