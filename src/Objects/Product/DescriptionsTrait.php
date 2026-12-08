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

namespace Splash\SyliusSplashPlugin\Objects\Product;

use Splash\Templates\ProductFields;

/**
 * Sylius Product Descriptions Fields
 */
trait DescriptionsTrait
{
    /**
     * List of System Available Locales
     *
     * @var array
     */
    protected array $availableLocales = array();

    /**
     * Build Fields using FieldFactory
     */
    public function buildDescriptionsFields(): void
    {
        $this->fieldsFactory()->setDefaultLanguage(
            $this->locator->getProductTranslationsManager()->getDefaultLocaleCode()
        );

        foreach ($this->locator->getProductTranslationsManager()->getLocales() as $locale) {
            //====================================================================//
            // Product Name without Options: Required in Default Language Only
            $this->fieldsFactory()
                ->createFromTemplate("name", ProductFields::ALTERNATE_NAME)
                ->setMultilang($locale->getCode())
                ->isRequired($this->locator->getProductTranslationsManager()->isDefaultLocale($locale))
            ;
            //====================================================================//
            // Product Name with Options
            $this->fieldsFactory()
                ->createFromTemplate("fullName", ProductFields::NAME)
                ->setMultilang($locale->getCode())
                ->isRequired(false)
                ->isListed(false)
                ->isReadOnly()
            ;
            //====================================================================//
            // Slug (Url)
            $this->fieldsFactory()
                ->createFromTemplate("slug", ProductFields::URL_REWRITE)
                ->setMultilang($locale->getCode())
                ->association("name")
                ->isIndexed()
            ;
            //====================================================================//
            // Long Description
            $this->fieldsFactory()
                ->createFromTemplate("description", ProductFields::LONG_DESCRIPTION)
                ->setMultilang($locale->getCode())
            ;
            //====================================================================//
            // Short Description
            $this->fieldsFactory()
                ->createFromTemplate("shortDescription", ProductFields::SHORT_DESCRIPTION)
                ->setMultilang($locale->getCode())
            ;
            //====================================================================//
            // Meta Description
            $this->fieldsFactory()
                ->createFromTemplate("metaDescription", ProductFields::META_DESCRIPTION)
                ->setMultilang($locale->getCode())
            ;
        }
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getDescriptionsFields(string $key, string $fieldName): void
    {
        //====================================================================//
        // Walk on All Available Languages
        foreach ($this->locator->getProductTranslationsManager()->getLocales() as $locale) {
            //====================================================================//
            // Decode Multi-lang Field Name
            $baseFieldName = $this->locator->getProductTranslationsManager()->fieldNameDecode($locale, $fieldName);
            //====================================================================//
            // READ Fields
            switch ($baseFieldName) {
                //====================================================================//
                // Direct Readings
                case 'name':
                case 'slug':
                case 'description':
                case 'shortDescription':
                case 'metaDescription':
                    $this->out[$fieldName] = $this->locator->getProductTranslationsManager()
                        ->getTranslated($this->object, $locale, $baseFieldName);
                    unset($this->in[$key]);

                    break;
                case 'fullName':
                    // Read Variant Name
                    $this->out[$fieldName] = $this->locator->getProductTranslationsManager()
                        ->getTranslated($this->object, $locale, 'name');
                    // Complet Variant Name with Options Values
                    $this->out[$fieldName] .= $this->locator->getProductAttributesManager()
                        ->getOptionsNameString($this->object, $locale);

                    unset($this->in[$key]);

                    break;
            }
        }
    }

    /**
     * Write Given Fields
     *
     * @param string      $fieldName Field Identifier / Name
     * @param null|string $fieldData Field Data
     */
    public function setDescriptionsFields(string $fieldName, ?string $fieldData): void
    {
        //====================================================================//
        // Walk on All Available Languages
        foreach ($this->locator->getProductTranslationsManager()->getLocales() as $locale) {
            //====================================================================//
            // Decode Multi-lang Field Name
            $baseFieldName = $this->locator->getProductTranslationsManager()->fieldNameDecode($locale, $fieldName);
            //====================================================================//
            // READ Fields
            switch ($baseFieldName) {
                //====================================================================//
                // Direct Readings
                case 'name':
                case 'slug':
                case 'description':
                case 'shortDescription':
                case 'metaDescription':
                    $updated = $this->locator->getProductTranslationsManager()->setTranslated(
                        $this->object,
                        $locale,
                        $baseFieldName,
                        (string) $fieldData
                    );
                    unset($this->in[$fieldName]);

                    if ($updated) {
                        $this->needUpdate("product");
                    }

                    break;
            }
        }
    }
}
