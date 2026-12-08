<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

namespace Onlineshopmodule\PrestaShop\Module\Vatnumber;

use Address;

class B2BIdentifierFactory
{
    protected $home_country = 0;
    protected $eu_countries = 0;

    public function __construct(
        $home_country,
        $eu_countries
    ) {
        $this->home_country = $this->filledValues($home_country);
        $this->eu_countries = $this->filledValues($eu_countries);
    }

    /**
     * @param mixed $value
     *
     * @return array<int, mixed>
     */
    private function filledValues($value): array
    {
        if (!is_array($value)) {
            $value = [$value];
        }

        return array_values(array_filter($value, static function ($item) {
            return $item !== null && $item !== '' && $item !== false && $item !== 0 && $item !== '0';
        }));
    }

    public function getB2BIdentifierForAddress(Address $address): B2BIdentifier
    {
        if (!$this->home_country || !$this->eu_countries) {
            throw new B2BIdentifierException('Countries are not set');
        }

        return new B2BIdentifier(
			$address,
			$this->home_country,
			$this->eu_countries
		);
    }
}
