<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

use Onlineshopmodule\PrestaShop\Module\Vatnumber\B2BIdentifier;
use Onlineshopmodule\PrestaShop\Module\Vatnumber\B2BIdentifierException;
use Onlineshopmodule\PrestaShop\Module\Vatnumber\B2BIdentifierFactory;

class VATNumberTaxManager implements TaxManagerInterface
{
	public static function isAvailableForThisAddress(Address $address)
	{
		if (!Validate::isLoadedObject($address)) {
			return false;
		}

		try {
			$b2b_identifier = (new B2BIdentifierFactory(
				json_decode(Configuration::get('GC_VATNUMBER_HOME_COUNTRY'), true),
				json_decode(Configuration::get('GC_VATNUMBER_EU_COUNTRIES'), true)
			))->getB2BIdentifierForAddress($address);

			return $b2b_identifier->getB2BType() === B2BIdentifier::TYPE_TAX_EXCL;
		} catch (B2BIdentifierException $e) {
			return false;
		}
	}

	public function getTaxCalculator()
	{
		// If the address matches the european vat number criterias no taxes are applied
		$tax = new Tax();
		$tax->rate = 0;

		return new TaxCalculator([$tax]);
	}
}
