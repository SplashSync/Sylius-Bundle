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

namespace Splash\SyliusSplashPlugin\Objects\Common;

use Splash\Templates\Common\CommonFields;

/**
 * Objects Creation & Last Change Dates (Sylius Timestampable Resources)
 */
trait TimestampTrait
{
    /**
     * Build Fields using FieldFactory
     */
    protected function buildTimestampFields(): void
    {
        //====================================================================//
        // Creation Date
        $this->fieldsFactory()
            ->createFromTemplate("createdAt", CommonFields::DATE_CREATED)
            ->isReadOnly()
        ;
        //====================================================================//
        // Last Change Date
        $this->fieldsFactory()
            ->createFromTemplate("updatedAt", CommonFields::DATE_MODIFIED)
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getTimestampFields(string $key, string $fieldName): void
    {
        switch ($fieldName) {
            //====================================================================//
            // Static Id Readings
            case 'createdAt':
            case 'updatedAt':
                $this->getGenericDateTime($fieldName);

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }
}
