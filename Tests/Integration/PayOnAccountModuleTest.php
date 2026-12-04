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

use PayOnAccount\PayOnAccount;
use Thelia\Domain\Credit\Service\OnAccountModules;
use Thelia\Module\OnAccountPaymentModuleInterface;

final class PayOnAccountModuleTest extends PayOnAccountTestCase
{
    public function testTheModuleIsOneOnAccountForTheCore(): void
    {
        self::assertInstanceOf(OnAccountPaymentModuleInterface::class, new PayOnAccount());
        self::assertTrue($this->getService(OnAccountModules::class)->isOnAccount((int) $this->onAccountModule()->getId()));
    }

    public function testTheModuleIsOfferedToACustomerWithTermsAndEnoughCreditLeft(): void
    {
        $customer = $this->creditCustomer('1000');
        $this->signIn($customer, $this->readyCart($customer, '300'));

        self::assertContains((int) $this->onAccountModule()->getId(), $this->offeredModuleIds());
    }

    public function testTheModuleIsNotOfferedToACustomerWithoutTerms(): void
    {
        $customer = $this->customer();
        $this->signIn($customer, $this->readyCart($customer, '10'));

        self::assertNotContains((int) $this->onAccountModule()->getId(), $this->offeredModuleIds());
        self::assertContains((int) $this->chequeModule()->getId(), $this->offeredModuleIds(), 'The other modules are not touched.');
    }

    public function testTheModuleIsNotOfferedWhenTheCartGoesOverWhatIsLeft(): void
    {
        $customer = $this->creditCustomer('1000');
        $this->signIn($customer, $this->readyCart($customer, '2000'));

        self::assertNotContains((int) $this->onAccountModule()->getId(), $this->offeredModuleIds());
    }

    public function testAnOrderPlacedWithTheModuleIsUnpaidAndCountedInTheOutstanding(): void
    {
        $buyer = $this->creditCustomer('1000');

        $order = $this->placeOnAccount($this->readyCart($buyer, '400'), $buyer);
        self::assertNull((new PayOnAccount())->pay($order), 'No payment page, no redirect: nothing is taken.');

        $stored = $this->stored($order);
        self::assertSame($this->notPaidStatusId(), (int) $stored->getStatusId());
        self::assertSame(1, $stored->getOutstanding());
        self::assertSame((int) $this->onAccountModule()->getId(), (int) $stored->getPaymentModuleId());
    }
}
