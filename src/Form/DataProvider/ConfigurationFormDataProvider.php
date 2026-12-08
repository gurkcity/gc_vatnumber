<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

namespace Onlineshopmodule\PrestaShop\Module\Vatnumber\Form\DataProvider;

use Onlineshopmodule\PrestaShop\Module\Vatnumber\CountryConfiguration;
use Onlineshopmodule\PrestaShop\Module\Vatnumber\Form\AbstractFormDataProvider;
use PrestaShop\PrestaShop\Core\Form\FormDataProviderInterface;

class ConfigurationFormDataProvider extends AbstractFormDataProvider implements FormDataProviderInterface
{
    public function getData()
    {
        return [
            'js_defer' => $this->configurationAdapter->get('JS_DEFER'),
            'theme' => $this->configurationAdapter->get('THEME'),
            'home_country' => $this->homeCountryValue(),
            'eu_countries' => $this->euCountryValue(),
        ];
    }

    public function setData(array $data)
    {
        if (isset($data['js_defer'])) {
            $this->updateConfiguration('JS_DEFER', 'js_defer', $data);
        }

        if (isset($data['theme'])) {
            $this->updateConfiguration('THEME', 'theme', $data);
        }

        if (array_key_exists('home_country', $data)) {
            $iso = strtoupper(trim((string) $data['home_country']));
            $data['home_country'] = json_encode(preg_match('/^[A-Z]{2}$/', $iso) ? $iso : '');
            $this->updateConfiguration('HOME_COUNTRY', 'home_country', $data);
        }

        if (array_key_exists('eu_countries', $data)) {
            $data['eu_countries'] = json_encode(array_values(array_unique(array_merge(
                CountryConfiguration::officialEuIsoCodes(),
                CountryConfiguration::toIsoList($data['eu_countries'])
            ))));
            $this->updateConfiguration('EU_COUNTRIES', 'eu_countries', $data);
        }

        return [];
    }

    private function homeCountryValue(): ?string
    {
        $iso = CountryConfiguration::firstIso($this->configurationAdapter->get('HOME_COUNTRY'));

        if ($iso === '' || !\Country::getByIso($iso)) {
            return null;
        }

        return $iso;
    }

    /**
     * @return string[]
     */
    private function euCountryValue(): array
    {
        return array_values(array_unique(array_merge(
            CountryConfiguration::officialEuIsoCodes(),
            CountryConfiguration::toIsoList($this->configurationAdapter->get('EU_COUNTRIES'))
        )));
    }
}
