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

namespace Splash\SyliusSplashPlugin\Services\Product;

use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Component\Product\Model\ProductOptionInterface;
use Sylius\Component\Product\Model\ProductOptionTranslationInterface;
use Sylius\Component\Product\Model\ProductOptionValueInterface;
use Sylius\Component\Product\Model\ProductOptionValueTranslationInterface;
use Sylius\Component\Product\Model\ProductTranslationInterface;
use Sylius\Component\Product\Model\ProductVariantInterface;
use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Product Translations Manager
 * Manage Access to Products Translations
 */
class TranslationsManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly FactoryInterface $productTranslationFactory,
        private readonly FactoryInterface $productOptionTranslationFactory,
        private readonly FactoryInterface $productOptionValueTranslationFactory,
        private readonly RepositoryInterface $localeRepository,
        private readonly ConfigurationManager $configuration,
    ) {
    }

    /**
     * Get Array of Available Locale
     *
     * @return array
     */
    public function getLocales(): array
    {
        static $locales;

        $locales = $locales ?? $this->localeRepository->findAll();

        return $locales;
    }

    /**
     * Check if Locale is Default Locale
     *
     * @param LocaleInterface $locale
     *
     * @return bool
     */
    public function isDefaultLocale(LocaleInterface $locale): bool
    {
        return ($locale->getCode() == $this->configuration->getLocale());
    }

    /**
     * Get Default Locale Iso Code
     *
     * @return string
     */
    public function getDefaultLocaleCode(): string
    {
        return $this->configuration->getLocale();
    }

    /**
     * Get Locale Field Id Suffix
     *
     * @param LocaleInterface $locale
     *
     * @return string
     */
    public function getLocaleSuffix(LocaleInterface $locale): string
    {
        return $this->isDefaultLocale($locale) ? "" : "_".$locale->getCode();
    }

    /**
     * Decode Multi-lang FieldName with ISO Code
     *
     * @param LocaleInterface $locale    Sylius Locale Object
     * @param string          $fieldName Complete Field Name
     *
     * @return string Base Field Name or Empty String
     */
    public function fieldNameDecode(LocaleInterface $locale, $fieldName): string
    {
        //====================================================================//
        // Default Language => No code in FieldName
        if ($this->isDefaultLocale($locale)) {
            return $fieldName;
        }
        //====================================================================//
        // Other Languages => Check if Code is in FieldName
        if (false === strpos($fieldName, (string) $locale->getCode())) {
            return "";
        }

        return substr($fieldName, 0, strlen($fieldName) - strlen((string) $locale->getCode()) - 1);
    }

    /**
     * Get Translated Product String
     *
     * @param ProductVariantInterface $variant
     * @param LocaleInterface         $locale
     * @param string                  $fieldName
     *
     * @return string
     */
    public function getTranslated(ProductVariantInterface $variant, LocaleInterface $locale, string $fieldName): string
    {
        $product = $variant->getProduct();
        if (!$product) {
            return "";
        }

        $translations = $product->getTranslations();
        if (isset($translations[$locale->getCode()])) {
            return (string) $translations[$locale->getCode()]->{ "get".ucfirst($fieldName) }();
        }

        return "";
    }

    /**
     * Set Translated Product String
     *
     * @param ProductVariantInterface $variant
     * @param LocaleInterface         $locale
     * @param string                  $fieldName
     * @param string                  $fieldData
     *
     * @return bool
     */
    public function setTranslated(
        ProductVariantInterface $variant,
        LocaleInterface $locale,
        string $fieldName,
        string $fieldData
    ): bool {
        //====================================================================//
        // Load Product Translations
        $isoCode = $locale->getCode();
        $product = $variant->getProduct();
        if (!$product) {
            return false;
        }
        $translations = $product->getTranslations();
        //====================================================================//
        // No Translation & Empty Value => Nothing to Do, Sylius Falls Back
        if (!isset($translations[$isoCode]) && ("" === $fieldData)) {
            return false;
        }
        //====================================================================//
        // Add Translation if No Exists
        if (!isset($translations[$isoCode])) {
            $translations[$isoCode] = $this->createTranslation($variant, $locale);
        }
        //====================================================================//
        // Compare Values
        $current = $translations[$locale->getCode()]->{ "get".ucfirst($fieldName) }();
        if ($current == $fieldData) {
            return false;
        }
        //====================================================================//
        // Write Value to Translation
        $translations[$isoCode]->{ "set".ucfirst($fieldName) }($fieldData);

        return true;
    }

    /**
     * Set Translated Product Option String
     *
     * @param ProductOptionInterface $option
     * @param LocaleInterface        $locale
     * @param string                 $fieldData
     *
     * @return bool
     */
    public function setOptionTranslation(
        ProductOptionInterface $option,
        LocaleInterface $locale,
        string $fieldData
    ): bool {
        //====================================================================//
        // Load Product Translations
        $isoCode = $locale->getCode();
        $translations = $option->getTranslations();
        //====================================================================//
        // Add Translation if No Exists
        /** @var null|ProductOptionTranslationInterface $translation */
        $translation = $translations[$isoCode] ?? null;
        if (!$translation) {
            $translations[$isoCode] = $translation = $this->createOptionTranslation($option, $locale);
        }
        //====================================================================//
        // Compare Values
        $current = $translation->getName();
        if ($current == $fieldData) {
            return false;
        }
        //====================================================================//
        // Write Value to Translation
        $translation->setName($fieldData);

        return true;
    }

    /**
     * Set Translated Product Option Value String
     *
     * @param ProductOptionValueInterface $optionValue
     * @param LocaleInterface             $locale
     * @param string                      $fieldData
     *
     * @return bool
     */
    public function setOptionValueTranslation(
        ProductOptionValueInterface $optionValue,
        LocaleInterface $locale,
        string $fieldData
    ): bool {
        //====================================================================//
        // Load Product Translations
        $isoCode = $locale->getCode();
        $translations = $optionValue->getTranslations();
        //====================================================================//
        // Add Translation if No Exists
        /** @var null|ProductOptionValueTranslationInterface $translation */
        $translation = $translations[$isoCode] ?? null;
        if (!$translation) {
            $translations[$isoCode] = $translation = $this->createOptionValueTranslation($optionValue, $locale);
        }
        //====================================================================//
        // Compare Values
        $current = $translation->getValue();
        if ($current == $fieldData) {
            return false;
        }
        //====================================================================//
        // Write Value to Translation
        $translation->setValue($fieldData);

        return true;
    }

    /**
     * Create New Product Translation
     *
     * @param ProductVariantInterface $variant
     * @param LocaleInterface         $locale
     *
     * @return ProductTranslationInterface
     */
    private function createTranslation(
        ProductVariantInterface $variant,
        LocaleInterface $locale
    ): ProductTranslationInterface {
        //====================================================================//
        // Create New Translation
        /** @var ProductTranslationInterface $translation */
        $translation = $this->productTranslationFactory->createNew();
        $translation->setLocale($locale->getCode());
        $translation->setTranslatable($variant->getProduct());
        //====================================================================//
        // Name & Slug are Required: Copied from Default Language
        $default = $variant->getProduct()?->getTranslations()[$this->getDefaultLocaleCode()] ?? null;
        if (!$default instanceof ProductTranslationInterface) {
            $default = null;
        }
        $translation->setName($default?->getName() ?: $variant->getCode());
        $translation->setSlug($default?->getSlug() ?: uniqid((string) $variant->getCode()));

        return $translation;
    }

    /**
     * Create New Product Option Translation
     *
     * @param ProductOptionInterface $option
     * @param LocaleInterface        $locale
     *
     * @return ProductOptionTranslationInterface
     */
    private function createOptionTranslation(
        ProductOptionInterface $option,
        LocaleInterface $locale
    ): ProductOptionTranslationInterface {
        //====================================================================//
        // Create New Option Translation
        /** @var ProductOptionTranslationInterface $translation */
        $translation = $this->productOptionTranslationFactory->createNew();
        $translation->setLocale($locale->getCode());
        $translation->setTranslatable($option);

        return $translation;
    }

    /**
     * Create New Product Option Translation
     *
     * @param ProductOptionValueInterface $optionValue
     * @param LocaleInterface             $locale
     *
     * @return ProductOptionValueTranslationInterface
     */
    private function createOptionValueTranslation(
        ProductOptionValueInterface $optionValue,
        LocaleInterface $locale
    ): ProductOptionValueTranslationInterface {
        //====================================================================//
        // Create New Option Value Translation
        /** @var ProductOptionValueTranslationInterface $translation */
        $translation = $this->productOptionValueTranslationFactory->createNew();
        $translation->setLocale($locale->getCode());
        $translation->setTranslatable($optionValue);

        return $translation;
    }
}
