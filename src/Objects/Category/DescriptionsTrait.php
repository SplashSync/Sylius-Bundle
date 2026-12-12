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

namespace Splash\SyliusSplashPlugin\Objects\Category;

use Splash\Templates\CategoryFields;

/**
 * Sylius Taxon Multilingual Fields: Name, Slug & Description
 */
trait DescriptionsTrait
{
    /**
     * Build Fields using FieldFactory
     */
    protected function buildDescriptionsFields(): void
    {
        $translations = $this->locator->getProductTranslationsManager();
        $this->fieldsFactory()->setDefaultLanguage($translations->getDefaultLocaleCode());

        foreach ($translations->getLocales() as $locale) {
            //====================================================================//
            // Name: Required & Listed in Default Language Only
            $isDefault = $translations->isDefaultLocale($locale);
            $this->fieldsFactory()
                ->createFromTemplate("name", CategoryFields::NAME)
                ->setMultilang((string) $locale->getCode())
                ->isRequired($isDefault)
                ->isListed($isDefault)
            ;
            //====================================================================//
            // Slug (Url)
            $this->fieldsFactory()
                ->createFromTemplate("slug", CategoryFields::URL_REWRITE)
                ->setMultilang((string) $locale->getCode())
            ;
            //====================================================================//
            // Description
            $this->fieldsFactory()
                ->createFromTemplate("description", CategoryFields::DESCRIPTION)
                ->setMultilang((string) $locale->getCode())
            ;
        }
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    protected function getDescriptionsFields(string $key, string $fieldName): void
    {
        $translations = $this->locator->getProductTranslationsManager();
        foreach ($translations->getLocales() as $locale) {
            //====================================================================//
            // Decode Multi-lang Field Name
            $baseFieldName = $translations->fieldNameDecode($locale, $fieldName);
            if (!in_array($baseFieldName, array("name", "slug", "description"), true)) {
                continue;
            }
            $this->out[$fieldName] = $this->locator->getCategoryTranslationsManager()
                ->getTranslated($this->object, $locale, $baseFieldName)
            ;
            unset($this->in[$key]);
        }
    }

    /**
     * Write Given Fields
     *
     * @param string      $fieldName Field Identifier / Name
     * @param null|string $fieldData Field Data
     */
    protected function setDescriptionsFields(string $fieldName, ?string $fieldData): void
    {
        $translations = $this->locator->getProductTranslationsManager();
        foreach ($translations->getLocales() as $locale) {
            //====================================================================//
            // Decode Multi-lang Field Name
            $baseFieldName = $translations->fieldNameDecode($locale, $fieldName);
            if (!in_array($baseFieldName, array("name", "slug", "description"), true)) {
                continue;
            }
            $updated = $this->locator->getCategoryTranslationsManager()->setTranslated(
                $this->object,
                $locale,
                $baseFieldName,
                (string) $fieldData
            );
            if ($updated) {
                $this->needUpdate();
            }
            unset($this->in[$fieldName]);
        }
    }
}
