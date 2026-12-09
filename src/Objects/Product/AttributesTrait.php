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

use Splash\SyliusSplashPlugin\Dictionary\SyliusAttributeTypes;
use Splash\SyliusSplashPlugin\Helpers\AttributeValueTransformer as Transformer;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Component\Product\Model\ProductAttributeInterface as Attribute;
use Sylius\Component\Product\Model\ProductAttributeTranslationInterface;

/**
 * Sylius Product Attributes Fields
 *
 * One field per attribute, in each language for translatable attributes.
 * Microdata is the attribute name in default language: same as other connectors (Akeneo, PrestaShop).
 */
trait AttributesTrait
{
    /**
     * Build Fields using FieldFactory
     */
    public function buildAttributesFields(): void
    {
        $translations = $this->locator->getProductTranslationsManager();
        foreach ($this->locator->getProductAttributeValuesManager()->getAttributes() as $attribute) {
            foreach ($translations->getLocales() as $locale) {
                $isDefault = $translations->isDefaultLocale($locale);
                if (!$isDefault && !Transformer::isTranslated($attribute)) {
                    continue;
                }
                $this->fieldsFactory()
                    ->create((string) Transformer::getFieldType($attribute))
                    ->identifier(SyliusAttributeTypes::toFieldId((string) $attribute->getCode()))
                    ->name(self::getAttributeName($attribute, (string) $locale->getCode()))
                    ->description(sprintf("[%s] %s", $attribute->getType(), $attribute->getCode()))
                    ->group(SyliusAttributeTypes::GROUP)
                    ->microData(
                        SyliusAttributeTypes::ITEM_TYPE,
                        self::getAttributeName($attribute, $translations->getDefaultLocaleCode())
                    )
                    ->addChoices(Transformer::getFieldChoices($attribute, (string) $locale->getCode()))
                ;
                if (Transformer::isTranslated($attribute)) {
                    $this->fieldsFactory()->setMultiLang((string) $locale->getCode());
                }
            }
        }
    }

    /**
     * Read requested Field
     *
     * @param string $key       Input List Key
     * @param string $fieldName Field Identifier / Name
     */
    public function getAttributesFields(string $key, string $fieldName): void
    {
        $attribute = $this->decodeAttributeField($fieldName, $locale);
        if (!$attribute || !$locale) {
            return;
        }
        $this->out[$fieldName] = $this->locator->getProductAttributeValuesManager()
            ->getValue($this->product, $attribute, $locale)
        ;
        unset($this->in[$key]);
    }

    /**
     * Write Given Fields
     *
     * @param string $fieldName Field Identifier / Name
     * @param mixed  $fieldData Field Data
     */
    public function setAttributesFields(string $fieldName, mixed $fieldData): void
    {
        $attribute = $this->decodeAttributeField($fieldName, $locale);
        if (!$attribute || !$locale) {
            return;
        }
        $updated = $this->locator->getProductAttributeValuesManager()
            ->setValue($this->product, $attribute, $locale, $fieldData)
        ;
        if ($updated) {
            $this->needUpdate("product");
        }
        unset($this->in[$fieldName]);
    }

    /**
     * Identify Attribute & Locale of a Field
     */
    private function decodeAttributeField(string $fieldName, ?LocaleInterface &$fieldLocale = null): ?Attribute
    {
        $translations = $this->locator->getProductTranslationsManager();
        foreach ($translations->getLocales() as $locale) {
            $code = SyliusAttributeTypes::toCode($translations->fieldNameDecode($locale, $fieldName));
            $attribute = $code ? $this->locator->getProductAttributeValuesManager()->getAttribute($code) : null;
            if (!$attribute) {
                continue;
            }
            if (Transformer::isTranslated($attribute) || $translations->isDefaultLocale($locale)) {
                $fieldLocale = $locale;

                return $attribute;
            }
        }

        return null;
    }

    /**
     * Get Attribute Name in a Language, Code if not Translated
     */
    private static function getAttributeName(Attribute $attribute, string $locale): string
    {
        $translation = $attribute->getTranslation($locale);
        $name = ($translation instanceof ProductAttributeTranslationInterface) ? $translation->getName() : null;

        return $name ?: (string) $attribute->getCode();
    }
}
