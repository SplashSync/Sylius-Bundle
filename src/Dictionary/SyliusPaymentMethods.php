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

namespace Splash\SyliusSplashPlugin\Dictionary;

use Splash\Core\Dictionary\Objects\Invoice\PaymentMethods;

/**
 * Default Mapping of Sylius Payments to Splash Payment Methods
 *
 * Default values of the bundle configuration (payment_methods & payment_gateways):
 * configured entries are merged over these ones.
 */
class SyliusPaymentMethods
{
    /**
     * Sylius Payment Method Code => Splash Payment Method Code
     *
     * Payment methods codes are defined by the shop admin: only usual codes
     * (Sylius fixtures & legacy plugins) are listed here.
     *
     * @var array<string, string>
     */
    public const METHODS = array(
        //====================================================================//
        // Offline Payments
        "cash_on_delivery" => PaymentMethods::COD,
        "bank_transfer" => PaymentMethods::BANK,
        "offline" => PaymentMethods::BANK,
        //====================================================================//
        // PayPal
        "paypal" => PaymentMethods::PAYPAL,
        "paypal_express_checkout" => PaymentMethods::PAYPAL,
        //====================================================================//
        // Stripe
        "stripe" => PaymentMethods::CREDIT_CARD,
        "stripe_checkout" => PaymentMethods::CREDIT_CARD,
    );

    /**
     * Sylius Gateway Factory Name => Splash Payment Method Code
     *
     * Used when the payment method code has no mapping. Offline gateway is not
     * listed: it may be a bank transfer as well as a cash on delivery.
     * Multi-methods platforms (Mollie, Adyen) are classified as Credit Card.
     *
     * @var array<string, string>
     */
    public const GATEWAYS = array(
        //====================================================================//
        // PayPal (Sylius 2.x & Sylius 1.x)
        "sylius_paypal" => PaymentMethods::PAYPAL,
        "sylius.pay_pal" => PaymentMethods::PAYPAL,
        "paypal_express_checkout" => PaymentMethods::PAYPAL,
        //====================================================================//
        // Stripe
        "stripe_checkout" => PaymentMethods::CREDIT_CARD,
        "stripe_web_elements" => PaymentMethods::CREDIT_CARD,
        "stripe" => PaymentMethods::CREDIT_CARD,
        //====================================================================//
        // Payments Platforms
        "mollie" => PaymentMethods::CREDIT_CARD,
        "mollie_subscription" => PaymentMethods::CREDIT_CARD,
        "adyen" => PaymentMethods::CREDIT_CARD,
    );

    /**
     * Sylius Gateway Factory Name => Payment Provider Name
     *
     * Payment service handling the methods of a gateway. Offline gateway has no provider.
     *
     * @var array<string, string>
     */
    public const PROVIDERS = array(
        "sylius_paypal" => "PayPal",
        "sylius.pay_pal" => "PayPal",
        "paypal_express_checkout" => "PayPal",
        "stripe_checkout" => "Stripe",
        "stripe_web_elements" => "Stripe",
        "stripe" => "Stripe",
        "mollie" => "Mollie",
        "mollie_subscription" => "Mollie",
        "adyen" => "Adyen",
    );
}
