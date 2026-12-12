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

namespace Splash\SyliusSplashPlugin\Services\Category;

use Splash\SyliusSplashPlugin\Services\System\ConfigurationManager;
use Sylius\Component\Locale\Model\LocaleInterface;
use Sylius\Component\Taxonomy\Model\TaxonInterface;
use Sylius\Component\Taxonomy\Model\TaxonTranslationInterface;
use Sylius\Resource\Factory\FactoryInterface;

/**
 * Categories Translations Manager
 * Read & Write Sylius Taxons Names, Slugs & Descriptions per Locale
 */
class TranslationsManager
{
    /**
     * Service Constructor
     */
    public function __construct(
        private readonly FactoryInterface $taxonTranslationFactory,
        private readonly CrudManager $crudManager,
        private readonly ConfigurationManager $configuration,
    ) {
    }

    /**
     * Get Translated Taxon String
     *
     * @param TaxonInterface  $taxon     Sylius Taxon
     * @param LocaleInterface $locale    Sylius Locale
     * @param string          $fieldName Translation Property: name, slug or description
     */
    public function getTranslated(TaxonInterface $taxon, LocaleInterface $locale, string $fieldName): string
    {
        $translation = self::findTranslation($taxon, (string) $locale->getCode());

        return $translation ? (string) $translation->{ "get".ucfirst($fieldName) }() : "";
    }

    /**
     * Set Translated Taxon String
     *
     * @param TaxonInterface  $taxon     Sylius Taxon
     * @param LocaleInterface $locale    Sylius Locale
     * @param string          $fieldName Translation Property: name, slug or description
     * @param string          $fieldData Received Value
     *
     * @return bool True if Taxon was Modified
     */
    public function setTranslated(
        TaxonInterface $taxon,
        LocaleInterface $locale,
        string $fieldName,
        string $fieldData
    ): bool {
        $isoCode = (string) $locale->getCode();
        $translation = self::findTranslation($taxon, $isoCode);
        //====================================================================//
        // No Translation & Empty Value => Nothing to Do, Sylius Falls Back
        if (!$translation && ("" === $fieldData)) {
            return false;
        }
        //====================================================================//
        // Add Translation if No Exists
        $translation ??= $this->createTranslation($taxon, $isoCode);
        //====================================================================//
        // Name & Slug are Required: Empty Values are Ignored
        if (("" === $fieldData) && in_array($fieldName, array("name", "slug"), true)) {
            return false;
        }
        //====================================================================//
        // Compare Values
        if ($translation->{ "get".ucfirst($fieldName) }() == $fieldData) {
            return false;
        }
        //====================================================================//
        // Write Value to Translation
        $translation->{ "set".ucfirst($fieldName) }($fieldData);

        return true;
    }

    /**
     * Get Taxon Name in Default Locale
     *
     * @param TaxonInterface $taxon Sylius Taxon
     */
    public function getDefaultName(TaxonInterface $taxon): string
    {
        $translation = self::findTranslation($taxon, $this->configuration->getLocale());

        return (string) $translation?->getName();
    }

    /**
     * Find an Existing Taxon Translation, without Locale Fallback
     *
     * @param TaxonInterface $taxon   Sylius Taxon
     * @param string         $isoCode Locale Code
     */
    private static function findTranslation(TaxonInterface $taxon, string $isoCode): ?TaxonTranslationInterface
    {
        $translation = $taxon->getTranslations()[$isoCode] ?? null;

        return ($translation instanceof TaxonTranslationInterface) ? $translation : null;
    }

    /**
     * Create New Taxon Translation
     *
     * Name & slug are required: copied from the default locale.
     *
     * @param TaxonInterface $taxon   Sylius Taxon
     * @param string         $isoCode Locale Code
     */
    private function createTranslation(TaxonInterface $taxon, string $isoCode): TaxonTranslationInterface
    {
        /** @var TaxonTranslationInterface $translation */
        $translation = $this->taxonTranslationFactory->createNew();
        $translation->setLocale($isoCode);
        $name = $this->getDefaultName($taxon) ?: (string) $taxon->getCode();
        $translation->setName($name);
        $translation->setSlug($this->crudManager->generateSlug($name, $isoCode));
        $taxon->addTranslation($translation);

        return $translation;
    }
}
