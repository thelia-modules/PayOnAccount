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

namespace PayOnAccount;

use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;
use Symfony\Component\HttpFoundation\Response;
use Thelia\Model\Order;
use Thelia\Module\AbstractPaymentModule;
use Thelia\Module\OnAccountPaymentModuleInterface;

/**
 * Pays an order on account: nothing is taken when it is placed, the order stays unpaid until
 * the customer settles it.
 *
 * Who may use it, within which limit, the outstanding and the due date are the business of the
 * core trade terms: a module that implements the marker interface is filtered, counted and
 * given a due date by the core, and this class decides none of it.
 */
final class PayOnAccount extends AbstractPaymentModule implements OnAccountPaymentModuleInterface
{
    public const DOMAIN_NAME = 'payonaccount';

    public function pay(Order $order): ?Response
    {
        return null;
    }

    /**
     * Always true: the offer to a given customer is decided by the core (MODULE_PAYMENT_IS_VALID),
     * from the trade terms, the block and what is left of the credit.
     */
    public function isValidPayment(): bool
    {
        return true;
    }

    public static function configureServices(ServicesConfigurator $services): void
    {
        $services->load(self::getModuleCode().'\\', __DIR__)
            ->exclude([
                __DIR__.'/I18n/*',
                __DIR__.'/Tests/*',
                __DIR__.'/PayOnAccount.php',
            ])
            ->autowire()
            ->autoconfigure();
    }
}
