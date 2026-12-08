<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

use Onlineshopmodule\PrestaShop\Module\Vatnumber\CountryConfiguration;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Store home country and EU countries as ISO codes.
 * An empty EU list is filled with the official member states.
 *
 * @param GC_Vatnumber $module
 *
 * @return bool
 */
function upgrade_module_9_1_0($module)
{
    try {
        if (!Module::isEnabled($module->name)) {
            return false;
        }

        $home = gc_vatnumber_910_convert_countries('GC_VATNUMBER_HOME_COUNTRY', true);
        $eu = gc_vatnumber_910_convert_countries('GC_VATNUMBER_EU_COUNTRIES', false);

        return $home && $eu;
    } catch (Exception $e) {
        /* @phpstan-ignore property.notFound */
        $module->getLogger()->upgrade->error($e->getMessage());

        return false;
    }
}

/**
 * @param string $name
 * @param bool $singleHome
 *
 * @return bool
 */
function gc_vatnumber_910_convert_countries($name, $singleHome)
{
    $rows = Db::getInstance()->executeS(
        'SELECT `id_configuration`, `value` FROM `' . _DB_PREFIX_ . 'configuration` WHERE `name` = \'' . pSQL($name) . '\''
    );

    if (!is_array($rows)) {
        return true;
    }

    foreach ($rows as $row) {
        if ($singleHome) {
            $value = json_encode(CountryConfiguration::firstIso($row['value']));
        } else {
            $value = json_encode(array_values(array_unique(array_merge(
                CountryConfiguration::officialEuIsoCodes(),
                CountryConfiguration::toIsoList($row['value'])
            ))));
        }

        $updated = Db::getInstance()->update(
            'configuration',
            ['value' => $value],
            '`id_configuration` = ' . (int) $row['id_configuration']
        );

        if (!$updated) {
            return false;
        }
    }

    return true;
}
