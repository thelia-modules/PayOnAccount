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

use PayOnAccount\Hook\Theme\OrderPlacedThemeHook;
use Thelia\Domain\Credit\Service\OnAccountEligibility;
use Thelia\Domain\Localization\Service\LangService;
use Thelia\Model\Order;
use Twig\Environment;

final class OrderPlacedThemeHookTest extends PayOnAccountTestCase
{
    public function testTheReminderGivesTheDelayOfTheTermsAndNoFigure(): void
    {
        $customer = $this->creditCustomer('1234.56');
        $order = $this->orderOnAccount($customer, '77.77');

        $html = $this->render($order);

        self::assertStringContainsString('Payment due 30 days from the invoice date', $html);
        $this->assertNoFigure($html);
    }

    public function testTheReminderSaysEndOfMonthWhenTheTermsDo(): void
    {
        $customer = $this->creditCustomer('1234.56', ['PaymentDelayStart' => 'end_of_month']);

        $html = $this->render($this->orderOnAccount($customer, '77.77'));

        self::assertStringContainsString('Payment due 30 days from the end of the month of the invoice date', $html);
        $this->assertNoFigure($html);
    }

    public function testTheReminderGivesTheDueDateOnceTheCoreKnowsIt(): void
    {
        $customer = $this->creditCustomer('1234.56');
        $order = $this->orderOnAccount($customer, '77.77');
        $order->setDueDate('2031-02-14')->save($this->getPropelConnection());

        $html = $this->render($order);

        self::assertStringContainsString('Payment due on', $html);
        self::assertStringContainsString('2031', $html);
        self::assertStringNotContainsString('days from', $html);
        $this->assertNoFigure($html);
    }

    public function testNothingIsSaidForAnOrderPaidAnotherWay(): void
    {
        $customer = $this->creditCustomer('1234.56');
        $order = $this->orderOnAccount($customer, '77.77');
        $order->setPaymentModuleId($this->chequeModule()->getId())->save($this->getPropelConnection());

        self::assertSame('', $this->render($order));
    }

    private function orderOnAccount(\Thelia\Model\Customer $customer, string $price): Order
    {
        $order = $this->fixtures->order($customer);
        $this->fixtures->orderProduct($order, ['price' => $price, 'promoPrice' => $price]);
        $order->setPaymentModuleId($this->onAccountModule()->getId())->setOutstanding(1)->save($this->getPropelConnection());
        $this->getService(\Thelia\Domain\TradeTerms\TradeTermsResolver::class)->reset();

        return $order;
    }

    private function render(Order $order): string
    {
        $hook = new OrderPlacedThemeHook(
            $this->getService(Environment::class),
            $this->getService('translator'),
            $this->getService(LangService::class),
            $this->getService(OnAccountEligibility::class),
        );

        self::assertTrue($hook->supports(OrderPlacedThemeHook::HOOK));

        return $hook->render(OrderPlacedThemeHook::HOOK, ['order' => $order]);
    }

    private function assertNoFigure(string $html): void
    {
        foreach (['1234', '77.77', '77,77', 'limit', 'outstanding'] as $leak) {
            self::assertStringNotContainsStringIgnoringCase($leak, $html);
        }
    }
}
