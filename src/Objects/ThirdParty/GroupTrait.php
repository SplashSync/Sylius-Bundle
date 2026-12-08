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

namespace Splash\SyliusSplashPlugin\Objects\ThirdParty;

use Splash\Core\Client\Splash;
use Splash\Core\Dictionary\SplFields;
use Splash\Core\Helpers\InlineHelper;
use Splash\Templates\ThirdPartyFields;

/**
 * Sylius Customers Group Fields
 *
 * Customer categories (standard template, inline list) is the reference
 * field: codes or names of groups, resolved by code then by name. Sylius
 * customers belong to a single group: the first value matching an existing
 * group wins, groups are never created on the fly.
 */
trait GroupTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildGroupFields(): void
    {
        //====================================================================//
        // Customer Categories (Inline List of Group Codes)
        $this->fieldsFactory()
            ->createFromTemplate("customer_categories", ThirdPartyFields::CUSTOMER_CATEGORIES)
            ->addChoices($groups = $this->locator->getCustomerGroupsManager()->getChoices())
            ->isLogged()
        ;
        //====================================================================//
        // No Group Defined => Field cannot be tested
        if (empty($groups)) {
            $this->fieldsFactory()->isNotTested();
        }
        //====================================================================//
        // Customer Group Code
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("customer_group")
            ->name("Customer Group")
            ->description("Customer Group Code")
            ->group("Categories")
            ->microData("http://schema.org/Organization", "customerGroup")
            ->isReadOnly()
        ;
        //====================================================================//
        // Customer Group Name
        $this->fieldsFactory()->create(SplFields::VARCHAR)
            ->identifier("customer_group_name")
            ->name("Customer Group Name")
            ->group("Categories")
            ->microData("http://schema.org/Organization", "customerGroupName")
            ->isReadOnly()
        ;
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getGroupFields(string $key, string $fieldName): void
    {
        $group = $this->object->getGroup();
        switch ($fieldName) {
            case 'customer_categories':
                $this->out[$fieldName] = InlineHelper::fromArray(
                    $group?->getCode() ? array($group->getCode()) : array()
                );

                break;
            case 'customer_group':
                $this->out[$fieldName] = $group?->getCode();

                break;
            case 'customer_group_name':
                $this->out[$fieldName] = $group?->getName();

                break;
            default:
                return;
        }
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     *
     * @param string $fieldName Field Identifier / Name
     * @param mixed  $fieldData Field Data
     */
    public function setGroupFields(string $fieldName, $fieldData): void
    {
        if ('customer_categories' != $fieldName) {
            return;
        }
        unset($this->in[$fieldName]);
        $values = InlineHelper::toArray(is_scalar($fieldData) ? (string) $fieldData : null);
        //====================================================================//
        // Empty List => Remove Customer from Group
        if (empty($values)) {
            if ($this->object->getGroup()) {
                $this->object->setGroup(null);
                $this->needUpdate();
            }

            return;
        }
        //====================================================================//
        // Resolve First Existing Group: by Code, then by Name
        $group = $this->locator->getCustomerGroupsManager()->findFirst($values);
        if (!$group) {
            Splash::log()->war(sprintf(
                "No existing customer group found in %s: customer group not changed",
                implode(", ", array_map('strval', $values))
            ));

            return;
        }
        //====================================================================//
        // Update Customer Group
        if ($group !== $this->object->getGroup()) {
            $this->object->setGroup($group);
            $this->needUpdate();
        }
    }
}
