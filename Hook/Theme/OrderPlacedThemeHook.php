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

namespace PayOnAccount\Hook\Theme;

use PayOnAccount\PayOnAccount;
use Symfony\Contracts\Translation\TranslatorInterface;
use Thelia\Core\Hook\Theme\ThemeHookInterface;
use Thelia\Domain\Credit\Service\OnAccountEligibility;
use Thelia\Domain\Localization\Service\LangService;
use Thelia\Domain\TradeTerms\PaymentDelayStart;
use Thelia\Model\Lang;
use Thelia\Model\Order;
use Twig\Environment;

/**
 * Reminds the buyer who just ordered on account when the shop expects to be paid, on the
 * confirmation page of a Twig front-office theme (theme hook order-placed.additional-payment-info).
 *
 * The due date when the core already knows it (it is set when the order is invoiced), otherwise
 * the payment delay of the trade terms. Never an amount, a limit or an outstanding: the sentence
 * carries nothing the buyer could use to deduce their credit.
 *
 * A theme words the block its own way with modules/PayOnAccount/<template> in its folder.
 */
final readonly class OrderPlacedThemeHook implements ThemeHookInterface
{
    public const HOOK = 'order-placed.additional-payment-info';

    public const TEMPLATE = 'order-placed.additional-payment-info.html.twig';

    private const THEME_TEMPLATE = 'modules/PayOnAccount/'.self::TEMPLATE;

    private const MODULE_TEMPLATE = '@PayOnAccountModule/frontOffice/default/'.self::TEMPLATE;

    private const DOMAIN = 'payonaccount.fo.default';

    public function __construct(
        private Environment $twig,
        private TranslatorInterface $translator,
        private LangService $langService,
        private OnAccountEligibility $eligibility,
    ) {
    }

    public function supports(string $hookName): bool
    {
        return self::HOOK === $hookName;
    }

    public function render(string $hookName, array $parameters): string
    {
        $order = $parameters['order'] ?? null;

        if (!$order instanceof Order || (int) $order->getPaymentModuleId() !== (int) PayOnAccount::getModuleId()) {
            return '';
        }

        $locale = $this->locale();
        $reminder = $this->reminder($order, $locale);

        if (null === $reminder) {
            return '';
        }

        return $this->twig->render($this->template(), ['order' => $order, 'reminder' => $reminder]);
    }

    private function reminder(Order $order, string $locale): ?string
    {
        $dueDate = $order->getDueDate('Y-m-d');

        if (null !== $dueDate) {
            return $this->translator->trans(
                'Payment due on %date%',
                ['%date%' => $this->formatDate(new \DateTimeImmutable($dueDate), $locale)],
                self::DOMAIN,
                $locale,
            );
        }

        $decision = $this->eligibility->decide($order->getCustomer(), null);

        if (null === $decision->paymentDelayDays) {
            return null;
        }

        $endOfMonth = PaymentDelayStart::EndOfMonth === $decision->paymentDelayStart;
        $message = match (true) {
            $endOfMonth && 0 === $decision->paymentDelayDays => 'Payment due at the end of the month',
            $endOfMonth => 'Payment due %days% days end of month',
            0 === $decision->paymentDelayDays => 'Payment due on receipt of the invoice',
            default => 'Payment due %days% days from the invoice date',
        };

        return $this->translator->trans($message, ['%days%' => $decision->paymentDelayDays], self::DOMAIN, $locale);
    }

    private function formatDate(\DateTimeImmutable $date, string $locale): string
    {
        if (!class_exists(\IntlDateFormatter::class)) {
            return $date->format('Y-m-d');
        }

        $formatted = (new \IntlDateFormatter($locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE))->format($date);

        return false === $formatted ? $date->format('Y-m-d') : $formatted;
    }

    private function template(): string
    {
        return $this->twig->getLoader()->exists(self::THEME_TEMPLATE) ? self::THEME_TEMPLATE : self::MODULE_TEMPLATE;
    }

    private function locale(): string
    {
        return (string) ($this->langService->getLang()?->getLocale() ?? Lang::getDefaultLanguage()->getLocale());
    }
}
