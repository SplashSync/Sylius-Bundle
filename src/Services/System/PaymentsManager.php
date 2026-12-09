<?php

/*
 *  This file is part of SplashSync Project.
 *
 *  Copyright (C) Splash Sync  <www.splashsync.com>
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *  For the full copyright and license information, please view the LICENSE
 *  file that was distributed with this source code.
 */

namespace Splash\SyliusSplashPlugin\Services\System;

use Doctrine\ORM\EntityRepository;
use Splash\Core\Dictionary\Objects\Invoice\PaymentMethods;
use Splash\Core\Helpers\DatesHelper;
use Splash\SyliusSplashPlugin\Dictionary\SyliusPaymentMethods;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\PaymentMethodInterface;
use Sylius\Component\Payment\Model\PaymentInterface;
use Sylius\Component\Payment\Model\PaymentMethodInterface as BasePaymentMethodInterface;

/**
 * Sylius Payments Manager
 *
 * Payment methods mapping (Sylius codes => Splash payment methods codes),
 * payments validation and payments values for Splash objects.
 */
class PaymentsManager
{
    /**
     * Sylius Payments States considered as Validated
     *
     * @var string[]
     */
    public const VALIDATED_STATES = array(
        PaymentInterface::STATE_AUTHORIZED,
        PaymentInterface::STATE_COMPLETED,
    );

    /**
     * Sylius Offline Gateway Factory Name
     */
    public const OFFLINE_GATEWAY = "offline";

    /**
     * Service Constructor
     *
     * @param EntityRepository<object> $paymentMethodRepository
     */
    public function __construct(
        private readonly ConfigurationManager $configuration,
        private readonly EntityRepository $paymentMethodRepository,
    ) {
    }

    //====================================================================//
    // PAYMENTS METHODS
    //====================================================================//

    /**
     * Get Payment Methods Mapping, from Bundle Configuration (Sylius Code => Splash Code)
     *
     * @return array<string, string>
     */
    public function getMethodsMapping(): array
    {
        return $this->configuration->getPaymentMethods();
    }

    /**
     * Get Payment Gateways Mapping, from Bundle Configuration (Gateway Factory => Splash Code)
     *
     * @return array<string, string>
     */
    public function getGatewaysMapping(): array
    {
        return $this->configuration->getPaymentGateways();
    }

    /**
     * Get Splash Payment Methods Choices: dictionary + configured custom codes
     *
     * @return array<string, string>
     */
    public function getMethodsChoices(): array
    {
        $choices = PaymentMethods::getChoices();
        foreach (array_merge($this->getMethodsMapping(), $this->getGatewaysMapping()) as $splashCode) {
            $choices[$splashCode] ??= $splashCode;
        }

        return $choices;
    }

    /**
     * Get Sylius Enabled Payment Methods, Ordered by Position
     *
     * @return PaymentMethodInterface[]
     */
    public function getEnabledMethods(): array
    {
        return array_values(array_filter(
            $this->paymentMethodRepository->findBy(array("enabled" => true), array("position" => "ASC")),
            static fn ($method): bool => $method instanceof PaymentMethodInterface
        ));
    }

    /**
     * Get Sylius Payment Method Code (Raw)
     */
    public function getMethodCode(PaymentInterface $payment): ?string
    {
        return $payment->getMethod()?->getCode() ?: null;
    }

    /**
     * Get Sylius Payment Method Gateway Factory Name (Raw)
     */
    public function getGatewayFactory(PaymentInterface $payment): ?string
    {
        $method = $payment->getMethod();

        return ($method instanceof PaymentMethodInterface) ? $this->getMethodGateway($method) : null;
    }

    /**
     * Get Splash Payment Method Code of a Payment
     */
    public function getSplashMethod(PaymentInterface $payment): ?string
    {
        $method = $payment->getMethod();
        if (!$method instanceof BasePaymentMethodInterface) {
            return null;
        }

        return $this->toSplashMethod($method);
    }

    /**
     * Get Splash Payment Method Code of a Sylius Payment Method
     *
     * Resolved from Sylius payment method code, then from its gateway factory.
     * Unmapped Sylius methods codes are returned as is:
     * Splash accepts application specific payment methods codes.
     */
    public function toSplashMethod(BasePaymentMethodInterface $method): ?string
    {
        $syliusCode = $method->getCode() ?: null;
        if (null === $syliusCode) {
            return null;
        }
        $gateway = ($method instanceof PaymentMethodInterface) ? (string) $this->getMethodGateway($method) : "";

        return $this->getMethodsMapping()[$syliusCode]
            ?? $this->getGatewaysMapping()[$gateway]
            ?? $syliusCode
        ;
    }

    /**
     * Get Sylius Payment Method Gateway Factory Name (Raw)
     */
    public function getMethodGateway(PaymentMethodInterface $method): ?string
    {
        return $method->getGatewayConfig()?->getFactoryName() ?: null;
    }

    /**
     * Get Payment Provider Name of a Sylius Payment Method
     *
     * Known gateways give their provider name, unknown ones their factory name.
     * Offline methods have no provider.
     */
    public function getMethodProvider(PaymentMethodInterface $method): ?string
    {
        $gateway = $this->getMethodGateway($method);
        if ((null === $gateway) || (self::OFFLINE_GATEWAY === $gateway)) {
            return null;
        }

        return SyliusPaymentMethods::PROVIDERS[$gateway] ?? $gateway;
    }

    /**
     * Check if a Splash Payment Method is Confirmed when Ordering
     *
     * @return null|bool NULL for application specific payment methods codes
     */
    public function isInstant(string $splashCode): ?bool
    {
        if (in_array($splashCode, PaymentMethods::live(), true)) {
            return true;
        }
        if (PaymentMethods::isInAdvance($splashCode) || PaymentMethods::isAfter($splashCode)) {
            return false;
        }

        return null;
    }

    //====================================================================//
    // PAYMENTS STATES
    //====================================================================//

    /**
     * Check if Payment is Validated (Authorized or Completed)
     */
    public function isValidated(PaymentInterface $payment): bool
    {
        return in_array($payment->getState(), self::VALIDATED_STATES, true);
    }

    /**
     * Get Order Validated Payments
     *
     * @return PaymentInterface[]
     */
    public function getValidatedPayments(OrderInterface $order): array
    {
        return array_values(array_filter(
            $order->getPayments()->toArray(),
            fn (PaymentInterface $payment): bool => $this->isValidated($payment)
        ));
    }

    //====================================================================//
    // PAYMENTS VALUES
    //====================================================================//

    /**
     * Get Payment Amount, in Currency Units
     */
    public function getAmount(PaymentInterface $payment): float
    {
        return (float) ($payment->getAmount() ?? 0) / 100;
    }

    /**
     * Get Payment Creation Date & Time
     */
    public function getCreatedAt(PaymentInterface $payment): ?string
    {
        return $payment->getCreatedAt()?->format(DatesHelper::DATETIME_CAST);
    }

    /**
     * Get Payment Last Update Date & Time
     */
    public function getUpdatedAt(PaymentInterface $payment): ?string
    {
        return $payment->getUpdatedAt()?->format(DatesHelper::DATETIME_CAST);
    }
}
