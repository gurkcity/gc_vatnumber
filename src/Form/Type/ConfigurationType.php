<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

namespace Onlineshopmodule\PrestaShop\Module\Vatnumber\Form\Type;

use Onlineshopmodule\PrestaShop\Module\Vatnumber\CountryConfiguration;
use PrestaShopBundle\Form\Admin\Type\MultistoreConfigurationType;
use PrestaShopBundle\Form\Admin\Type\SwitchType;
use PrestaShopBundle\Form\Admin\Type\TranslatorAwareType;
use PrestaShopBundle\Translation\TranslatorInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;

class ConfigurationType extends TranslatorAwareType
{
    protected $context;
    protected $config;
    protected $module;

    public function __construct(
        TranslatorInterface $translator,
        array $locales,
        \Context $context,
        \GC_Vatnumber $module
    ) {
        parent::__construct($translator, $locales);

        $this->context = $context;
        $this->module = $module;
        $this->config = $this->module->config;
    }

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('home_country', ChoiceType::class, [
                'label' => $this->trans('Home country', 'Modules.Gcvatnumber.Admin'),
                'help' => $this->trans('Select a country here that corresponds to you home country', 'Modules.Gcvatnumber.Admin'),
                'choices' => $this->homeCountryChoices(),
                'multistore_configuration_key' => $this->config->getName('HOME_COUNTRY'),
                'required' => true,
                'placeholder' => $this->trans('-- Choose a country --', 'Modules.Gcvatnumber.Admin'),
                'multiple' => false,
            ])
            ->add('eu_countries', EuCountryChoiceType::class, [
                'label' => $this->trans('Select EU-Countries', 'Modules.Gcvatnumber.Admin'),
                'help' => $this->trans('Official EU member states stay selected. Additional countries can be marked in the list.', 'Modules.Gcvatnumber.Admin'),
                'countries' => $this->countryRows(),
                'zones' => $this->countryZones(),
                'official_iso_codes' => CountryConfiguration::officialEuIsoCodes(),
                'multistore_configuration_key' => $this->config->getName('EU_COUNTRIES'),
                'required' => false,
            ])
        ;

        if ($this->module->hasJavascriptFiles()) {
            $builder
                ->add('js_defer', SwitchType::class, [
                    'label' => $this->trans('Load JS deferred', 'Modules.Gcvatnumber.Admin'),
                    'help' => $this->trans('Enable this option to load JavaScript files with the "defer" attribute, improving page load performance.', 'Modules.Gcvatnumber.Admin'),
                    'multistore_configuration_key' => $this->config->getName('JS_DEFER'),
                    'required' => false,
                ])
            ;
        }

        if (
            $this->module->hasHummingbirdTemplates()
            || $this->module->hasHummingbirdJavascriptOrStylesheets()
        ) {
            $shop = $this->context->shop ?? null;
            $theme = $shop ? $shop->theme_name : null;

            $builder
                ->add('theme', ChoiceType::class, [
                    'label' => $this->trans('Theme', 'Modules.Gcvatnumber.Admin'),
                    'help' => $this->trans('This module uses front office templates optimized for the original PrestaShop themes "Classic" and "Hummingbird". Select which original PrestaShop theme your shop theme is based on. The theme of this shop "%shop%" is currently "%theme%".', 'Modules.Gcvatnumber.Admin', ['%shop%' => $shop ? $shop->name : '', '%theme%' => $theme]),
                    'choices' => [
                        $this->trans('Theme based on "classic"', 'Modules.Gcvatnumber.Admin') => 'classic',
                        $this->trans('Theme based on "hummingbird"', 'Modules.Gcvatnumber.Admin') => 'hummingbird',
                    ],
                    'multistore_configuration_key' => $this->config->getName('THEME'),
                    'required' => true,
                ])
            ;
        }
    }

    public function getParent(): string
    {
        return MultistoreConfigurationType::class;
    }

    /**
     * @return array<string, string>
     */
    private function homeCountryChoices(): array
    {
        $choices = [];

        foreach ($this->countryRows() as $country) {
            $choices[$country['name'] . ' (' . $country['iso_code'] . ')'] = $country['iso_code'];
        }

        return $choices;
    }

    /**
     * @return string[]
     */
    private function countryZones(): array
    {
        $zones = [];

        foreach ($this->countryRows() as $country) {
            if ($country['zone'] !== '') {
                $zones[$country['zone']] = $country['zone'];
            }
        }

        $zones = array_values($zones);
        sort($zones, SORT_NATURAL | SORT_FLAG_CASE);

        return $zones;
    }

    /**
     * @return array<int, array{iso_code: string, name: string, zone: string, active: bool, official: bool}>
     */
    private function countryRows(): array
    {
        static $countries = null;

        if ($countries !== null) {
            return $countries;
        }

        $countries = [];
        $langId = (int) ($this->context->language->id ?? 0);
        $rows = \Country::getCountries($langId, false, false, false);
        $officialIsoCodes = CountryConfiguration::officialEuIsoCodes();

        foreach ($rows as $row) {
            $isoCode = strtoupper((string) ($row['iso_code'] ?? ''));

            if (!preg_match('/^[A-Z]{2}$/', $isoCode)) {
                continue;
            }

            $countries[] = [
                'iso_code' => $isoCode,
                'name' => (string) ($row['country'] ?? $isoCode),
                'zone' => (string) ($row['zone'] ?? ''),
                'active' => (bool) ($row['active'] ?? false),
                'official' => in_array($isoCode, $officialIsoCodes, true),
            ];
        }

        return $countries;
    }
}
