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

namespace Test\Splash\SyliusSplashPlugin\Core;

use PHPUnit\Framework\Assert;
use Splash\Core\Dictionary\Objects\Invoice\PaymentMethods;
use Splash\SyliusSplashPlugin\DependencyInjection\Configuration;
use Splash\SyliusSplashPlugin\Dictionary\SyliusPaymentMethods;
use Splash\SyliusSplashPlugin\Phpunit\SyliusContainerTrait;
use Splash\SyliusSplashPlugin\Services\System\PaymentsManager;
use Sylius\Bundle\PayumBundle\Model\GatewayConfigInterface;
use Sylius\Component\Core\Model\PaymentMethodInterface;
use Sylius\Component\Payment\Model\PaymentInterface;
use Sylius\Resource\Factory\FactoryInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Config\Definition\Processor;

/**
 * Splash Payments Manager: Payment Methods Mapping & Payments States
 */
class Unit03PaymentsTest extends KernelTestCase
{
    use SyliusContainerTrait;

    /**
     * CI/CD Configured Payment Methods (ci/config/packages/splash.yaml)
     */
    private const CONFIGURED_METHODS = array(
        "offline" => PaymentMethods::CASH,
        "splash_test_method" => PaymentMethods::CREDIT_CARD,
    );

    /**
     * CI/CD Configured Payment Gateways (ci/config/packages/splash.yaml)
     */
    private const CONFIGURED_GATEWAYS = array(
        "mollie" => PaymentMethods::PAYPAL,
        "splash_test_gateway" => PaymentMethods::CHECK,
    );

    /**
     * Default Mappings are Configuration Default Values, Built on Splash Dictionary
     */
    public function testDefaultMappings(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), array());
        Assert::assertSame(SyliusPaymentMethods::METHODS, $config["payment_methods"]);
        Assert::assertSame(SyliusPaymentMethods::GATEWAYS, $config["payment_gateways"]);
        foreach (array_merge(SyliusPaymentMethods::METHODS, SyliusPaymentMethods::GATEWAYS) as $splashCode) {
            Assert::assertContains($splashCode, PaymentMethods::all());
        }
    }

    /**
     * Configured Mappings are Merged over Default Mappings & Give Field Choices
     */
    public function testConfiguredMappings(): void
    {
        $manager = $this->getPaymentsManager();
        Assert::assertSame(
            array_replace(SyliusPaymentMethods::METHODS, self::CONFIGURED_METHODS),
            $manager->getMethodsMapping()
        );
        Assert::assertSame(
            array_replace(SyliusPaymentMethods::GATEWAYS, self::CONFIGURED_GATEWAYS),
            $manager->getGatewaysMapping()
        );
        //====================================================================//
        // All Mapped Codes are Field Choices
        $choices = $manager->getMethodsChoices();
        foreach (array_merge($manager->getMethodsMapping(), $manager->getGatewaysMapping()) as $splashCode) {
            Assert::assertArrayHasKey($splashCode, $choices);
        }
    }

    /**
     * Sylius Payments Methods are Converted to Splash Codes
     */
    public function testSplashMethod(): void
    {
        $manager = $this->getPaymentsManager();
        //====================================================================//
        // No Payment Method
        $payment = $this->createPayment(null);
        Assert::assertNull($manager->getMethodCode($payment));
        Assert::assertNull($manager->getGatewayFactory($payment));
        Assert::assertNull($manager->getSplashMethod($payment));
        //====================================================================//
        // Mapped Methods Codes: Win over Gateways
        foreach ($manager->getMethodsMapping() as $syliusCode => $splashCode) {
            $payment = $this->createPayment($syliusCode, "splash_test_gateway");
            Assert::assertSame($syliusCode, $manager->getMethodCode($payment));
            Assert::assertSame($splashCode, $manager->getSplashMethod($payment));
        }
        //====================================================================//
        // Unmapped Methods Codes: Mapped Gateways
        foreach ($manager->getGatewaysMapping() as $factory => $splashCode) {
            $payment = $this->createPayment("splash_unmapped_method", $factory);
            Assert::assertSame($factory, $manager->getGatewayFactory($payment));
            Assert::assertSame($splashCode, $manager->getSplashMethod($payment));
        }
        //====================================================================//
        // Unmapped Method & Gateway: Sylius Code is Sent as is
        foreach (array(null, "offline", "splash_unmapped_gateway") as $factory) {
            $payment = $this->createPayment("splash_unmapped_method", $factory);
            Assert::assertSame("splash_unmapped_method", $manager->getSplashMethod($payment));
        }
    }

    /**
     * Only Authorized & Completed Payments are Validated
     */
    public function testValidatedStates(): void
    {
        $manager = $this->getPaymentsManager();
        $payment = $this->createPayment(null);
        $states = array(
            PaymentInterface::STATE_CART,
            PaymentInterface::STATE_NEW,
            PaymentInterface::STATE_PROCESSING,
            PaymentInterface::STATE_AUTHORIZED,
            PaymentInterface::STATE_COMPLETED,
            PaymentInterface::STATE_FAILED,
            PaymentInterface::STATE_CANCELLED,
            PaymentInterface::STATE_REFUNDED,
        );
        foreach ($states as $state) {
            $payment->setState($state);
            Assert::assertSame(
                in_array($state, PaymentsManager::VALIDATED_STATES, true),
                $manager->isValidated($payment),
                "Wrong validation for payment state ".$state
            );
        }
    }

    /**
     * Create an In-Memory Sylius Payment, with an In-Memory Payment Method & Gateway
     */
    private function createPayment(?string $methodCode, ?string $factoryName = null): PaymentInterface
    {
        $payment = $this->createResource("sylius.factory.payment");
        Assert::assertInstanceOf(PaymentInterface::class, $payment);
        if (null === $methodCode) {
            return $payment;
        }
        $method = $this->createResource("sylius.factory.payment_method");
        Assert::assertInstanceOf(PaymentMethodInterface::class, $method);
        $method->setCode($methodCode);
        if (null !== $factoryName) {
            $gateway = $this->createResource("sylius.factory.gateway_config");
            Assert::assertInstanceOf(GatewayConfigInterface::class, $gateway);
            $gateway->setFactoryName($factoryName);
            $gateway->setGatewayName($factoryName);
            $method->setGatewayConfig($gateway);
        }
        $payment->setMethod($method);

        return $payment;
    }

    /**
     * Create an In-Memory Sylius Resource from its Factory Service
     */
    private function createResource(string $factoryId): object
    {
        $factory = $this->getSyliusService($factoryId);
        Assert::assertInstanceOf(FactoryInterface::class, $factory);

        return $factory->createNew();
    }
}
