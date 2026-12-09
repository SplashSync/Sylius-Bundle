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

namespace Splash\SyliusSplashPlugin\Models\Configuration;

/**
 * Storage & Access to Logistic Features Configuration
 *
 * - Logistic mode: orders status & shipments are driven by a logistic application (WMS / OMS).
 * - Multi-shipments mode: orders may be shipped in several parcels.
 * - Simple shipping mode: logistic mode with a single parcel per order (first shipment).
 */
trait LogisticConfigurationTrait
{
    /**
     * Logistic Mode Feature: Orders Status & Shipments Driven by a Logistic Application
     */
    private bool $logistic = false;

    /**
     * Multi-Shipments Feature: Orders Shipped in Several Parcels
     */
    private bool $multiShipments = false;

    /**
     * Check if Logistic Mode is Enabled
     */
    public function isLogisticMode(): bool
    {
        return $this->logistic;
    }

    /**
     * Check if Multi-Shipments Mode is Enabled
     */
    public function isMultiShipmentsMode(): bool
    {
        return $this->multiShipments;
    }

    /**
     * Check if Simple Shipping Mode is Enabled: Logistic Mode without Multi-Shipments
     */
    public function isSimpleShippingMode(): bool
    {
        return $this->logistic && !$this->multiShipments;
    }

    /**
     * Load Logistic Features from Bundle Configuration
     *
     * @param array<string, mixed> $configuration Processed Bundle Configuration
     */
    protected function configureLogistic(array $configuration): void
    {
        $features = (array) ($configuration["features"] ?? array());
        $this->logistic = (bool) ($features["logistic"] ?? false);
        $this->multiShipments = (bool) ($features["multi_shipments"] ?? false);
    }
}
