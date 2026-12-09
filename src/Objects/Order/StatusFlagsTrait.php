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
use Splash\SyliusSplashPlugin\Helpers\OrderStatusIdentifier;
use Splash\Templates\Order\OrderStatusFields;

/**
 * Sylius Order Status Flags: Splash Normalized Booleans
 */
trait StatusFlagsTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildStatusFlagsFields(): void
    {
        //====================================================================//
        // Order Status Flags from Templates
        $templates = array(
            "isCanceled" => OrderStatusFields::IS_CANCELED,
            "isDraft" => OrderStatusFields::IS_DRAFT,
            "isProcessing" => OrderStatusFields::IS_VALIDATED,
            "isPaid" => OrderStatusFields::IS_PAID,
        );
        foreach ($templates as $fieldId => $template) {
            $this->fieldsFactory()
                ->createFromTemplate($fieldId, $template)
                ->group("Meta")
                ->isReadOnly()
            ;
        }
        //====================================================================//
        // Order is Validated (Information Only, No Template)
        $this->fieldsFactory()->create(SplFields::BOOL)
            ->identifier("isValidated")
            ->name("Is Validated")
            ->description("Checkout Completed")
            ->group("Meta")
            ->isReadOnly()
        ;
        //====================================================================//
        // Order is Shipped (Information Only, No Template)
        $this->fieldsFactory()->create(SplFields::BOOL)
            ->identifier("isShipped")
            ->name("Is Shipped")
            ->description("Shipping Completed")
            ->group("Meta")
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getStatusFlagsFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            case 'isCanceled':
                $this->out[$fieldName] = OrderStatusIdentifier::isCanceled($this->object);

                break;
            case 'isDraft':
                $this->out[$fieldName] = OrderStatusIdentifier::isDraft($this->object);

                break;
            case 'isValidated':
                $this->out[$fieldName] = OrderStatusIdentifier::isValidated($this->object);

                break;
            case 'isProcessing':
                $this->out[$fieldName] = OrderStatusIdentifier::isProcessing($this->object);

                break;
            case 'isShipped':
                $this->out[$fieldName] = OrderStatusIdentifier::isShipped($this->object);

                break;
            case 'isPaid':
                $this->out[$fieldName] = OrderStatusIdentifier::isPaid($this->object);

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }
}
