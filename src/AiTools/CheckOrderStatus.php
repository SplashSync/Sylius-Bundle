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

namespace Splash\SyliusSplashPlugin\AiTools;

use Splash\Bundle\Attributes\AsStandaloneAiTool;
use Splash\Bundle\Models\AbstractStandaloneAiTool;
use Splash\Capabilities\Order\CheckStatus as CheckStatusCapability;
use Splash\Core\Helpers\DatesHelper;
use Splash\Core\Helpers\PricesHelper;
use Splash\Core\Interfaces\AiTools\CapabilityAwareInterface;
use Splash\SyliusSplashPlugin\Helpers\OrderStatusIdentifier;
use Splash\SyliusSplashPlugin\Services\SyliusSplashLocator;
use Sylius\Component\Core\Model\OrderInterface;

/**
 * Sylius Order Status Check: Where Orders Stand, by Order Number
 *
 * Same status as the Order object; label is the Sylius order state, as translated by Sylius.
 * Sylius has no invoice number and no tracking url: never returned.
 */
#[AsStandaloneAiTool]
class CheckOrderStatus extends AbstractStandaloneAiTool implements CapabilityAwareInterface
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly SyliusSplashLocator $locator,
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCapability(): string
    {
        return CheckStatusCapability::class;
    }

    /**
     * @inheritDoc
     */
    protected function run(array $inputs): array
    {
        $manager = $this->locator->getOrderCrudManager();
        $items = array();
        foreach (array_slice((array) ($inputs["references"] ?? array()), 0, 20) as $number) {
            $order = is_scalar($number) ? $manager->findByNumber((string) $number) : null;
            if ($order) {
                $items[] = $this->toItem($order);
            }
        }

        return $items;
    }

    /**
     * Build Order Status Item
     *
     * @return array<string, mixed>
     */
    private function toItem(OrderInterface $order): array
    {
        $date = $order->getCheckoutCompletedAt();

        return array_filter(
            array(
                "reference" => (string) $order->getNumber(),
                "status" => (string) OrderStatusIdentifier::toSplash($order),
                "label" => $this->locator->getOrderStatesManager()->getReadable($order->getState()),
                "date" => $date?->format(DatesHelper::DATE_CAST),
                "total" => $this->getTotal($order),
                "paid" => OrderStatusIdentifier::isPaid($order),
                "shipments" => $this->getShipments($order) ?: null,
            ),
            static fn ($value): bool => null !== $value
        );
    }

    /**
     * Get Order Total, Tax Included
     *
     * @return null|array<string, mixed>
     */
    private function getTotal(OrderInterface $order): ?array
    {
        $total = $order->getTotal();
        $taxExcl = $total - $order->getTaxTotal();
        $vat = ($taxExcl > 0) ? round(100 * $order->getTaxTotal() / $taxExcl, 2) : 0.0;
        $price = PricesHelper::encode(null, $vat, (double) ($total / 100), $order->getCurrencyCode() ?? "USD");

        return is_array($price) ? $price : null;
    }

    /**
     * Get Order Shipments
     *
     * @return array<int, array<string, string>>
     */
    private function getShipments(OrderInterface $order): array
    {
        $manager = $this->locator->getOrderShipmentsManager();
        $shipments = array();
        foreach ($order->getShipments() as $shipment) {
            $shipments[] = array_filter(
                array(
                    "carrier" => $shipment->getMethod()?->getName(),
                    "trackingNumber" => $shipment->getTracking(),
                    "status" => $manager->getStatus($shipment),
                    "rawStatus" => $shipment->getState(),
                ),
                static fn ($value): bool => !empty($value)
            );
        }

        return $shipments;
    }
}
