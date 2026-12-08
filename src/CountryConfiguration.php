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

class CountryConfiguration
{
    /**
     * Official EU member states for 2027. Greece is GR, the ISO code stored by PrestaShop.
     */
    private const EU_ISO_CODES = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR',
        'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL',
        'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    ];

    /**
     * @return string[]
     */
    public static function officialEuIsoCodes(): array
    {
        return self::EU_ISO_CODES;
    }

    /**
     * @param mixed $stored JSON string, ISO code, country id, or a list of those
     *
     * @return string[]
     */
    public static function toIsoList($stored): array
    {
        $isos = [];

        foreach (self::decodeList($stored) as $item) {
            $iso = self::isoFromItem($item);

            if ($iso !== '') {
                $isos[] = $iso;
            }
        }

        return array_values(array_unique($isos));
    }

    /**
     * @param mixed $stored
     */
    public static function firstIso($stored): string
    {
        $isos = self::toIsoList($stored);

        return $isos[0] ?? '';
    }

    /**
     * @param mixed $stored
     *
     * @return array<int, mixed>
     */
    private static function decodeList($stored): array
    {
        if (is_array($stored)) {
            return $stored;
        }

        if (!is_string($stored) || $stored === '') {
            return [];
        }

        $decoded = json_decode($stored, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        if (is_string($decoded) && $decoded !== '') {
            return [$decoded];
        }

        if (preg_match('/^[A-Za-z]{2}$/', $stored)) {
            return [strtoupper($stored)];
        }

        return [];
    }

    /**
     * @param mixed $item
     */
    private static function isoFromItem($item): string
    {
        if (is_int($item) || (is_string($item) && ctype_digit($item))) {
            if ((int) $item <= 0) {
                return '';
            }

            $iso = \Country::getIsoById((int) $item);

            return is_string($iso) ? strtoupper($iso) : '';
        }

        $iso = strtoupper(trim((string) $item));

        return preg_match('/^[A-Z]{2}$/', $iso) ? $iso : '';
    }
}
