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

namespace Splash\SyliusSplashPlugin\Objects\Order;

use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\DatesHelper;
use Splash\Core\Helpers\ListsHelper;
use Splash\Templates\Accounting\AccountingPaymentsFields;
use Sylius\Component\Payment\Model\PaymentInterface;

/**
 * Sylius Customer Order Payments Field
 *
 * Only validated payments are listed (see PaymentsManager).
 */
trait PaymentsTrait
{
    /**
     * Order Payments Fields Templates
     *
     * @var array<string, class-string>
     */
    private static array $paymentsTemplates = array(
        "createdAt" => AccountingPaymentsFields::PAYMENT_DATE,
        "id" => AccountingPaymentsFields::PAYMENT_NUMBER,
        "method" => AccountingPaymentsFields::PAYMENT_MODE,
        "amount" => AccountingPaymentsFields::PAYMENT_AMOUNT,
    );

    /**
     * Order Payments Raw Sylius Fields: Read Only, No Microdata
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private static array $paymentsRawFields = array(
        "methodCode" => array(SplFields::VARCHAR, "Method Code", "Sylius Payment Method Code"),
        "methodGateway" => array(SplFields::VARCHAR, "Method Gateway", "Sylius Payment Method Gateway Factory"),
        "state" => array(SplFields::VARCHAR, "State", "Sylius Payment State"),
        "createdDateTime" => array(SplFields::DATETIME, "Created At", "Sylius Payment Creation Date & Time"),
        "updatedDateTime" => array(SplFields::DATETIME, "Updated At", "Sylius Payment Last Update Date & Time"),
    );

    /**
     * Build Fields using FieldFactory
     */
    protected function buildPaymentsFields(): void
    {
        //====================================================================//
        // Order Payments from Templates
        foreach (self::$paymentsTemplates as $fieldId => $template) {
            $this->fieldsFactory()
                ->createFromTemplate($fieldId, $template)
                ->inList("payments")
                ->group("Payments")
                ->isReadOnly()
            ;
            if ("method" == $fieldId) {
                $this->fieldsFactory()->addChoices(
                    $this->locator->getPaymentsManager()->getMethodsChoices()
                );
            }
        }
        //====================================================================//
        // Payment Currency (No Template)
        $this->fieldsFactory()->create(SplFields::CURRENCY)
            ->identifier("currencyCode")
            ->inList("payments")
            ->name("Currency")
            ->description("Payment Currency")
            ->microData("http://schema.org/PaymentChargeSpecification", "priceCurrency")
            ->group("Payments")
            ->isReadOnly()
        ;
        //====================================================================//
        // Payments Raw Sylius Values (No Template, No Microdata)
        foreach (self::$paymentsRawFields as $fieldId => list($type, $name, $description)) {
            $this->fieldsFactory()->create($type)
                ->identifier($fieldId)
                ->inList("payments")
                ->name($name)
                ->description($description)
                ->group("Payments")
                ->isReadOnly()
            ;
        }
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getPaymentsFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Check if List field & Init List Array
        $fieldId = ListsHelper::initOutput($this->out, "payments", $fieldName);
        if (!$fieldId) {
            return;
        }
        if (!array_key_exists($fieldId, self::$paymentsTemplates)
            && !array_key_exists($fieldId, self::$paymentsRawFields)
            && ("currencyCode" != $fieldId)
        ) {
            return;
        }
        //====================================================================//
        // Fill List with Data
        $payments = $this->locator->getPaymentsManager()->getValidatedPayments($this->object);
        foreach ($payments as $index => $payment) {
            ListsHelper::insert(
                $this->out,
                "payments",
                $fieldName,
                $index,
                $this->getPaymentValue($payment, $fieldId)
            );
        }
        unset($this->in[$key]);
    }

    /**
     * Read Sylius Payment Field Value
     *
     * @param PaymentInterface $payment Sylius Payment
     * @param string           $fieldId Payment Field Identifier
     */
    private function getPaymentValue(PaymentInterface $payment, string $fieldId): float|string|null
    {
        $manager = $this->locator->getPaymentsManager();

        return match ($fieldId) {
            'createdAt' => $payment->getCreatedAt()?->format(DatesHelper::DATE_CAST),
            'id' => (string) $payment->getId(),
            'currencyCode' => (string) $payment->getCurrencyCode(),
            'state' => (string) $payment->getState(),
            'method' => $manager->getSplashMethod($payment),
            'methodCode' => $manager->getMethodCode($payment),
            'methodGateway' => $manager->getGatewayFactory($payment),
            'amount' => $manager->getAmount($payment),
            'createdDateTime' => $manager->getCreatedAt($payment),
            'updatedDateTime' => $manager->getUpdatedAt($payment),
            default => null,
        };
    }
}
