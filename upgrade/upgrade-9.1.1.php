<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

use Onlineshopmodule\PrestaShop\Module\Vatnumber\Maintenance\Maintenance;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Stop rewriting order prices after payment and store the invoice notice for new exempt orders.
 *
 * @param GC_Vatnumber $module
 *
 * @return bool
 */
function upgrade_module_9_1_1($module)
{
    try {
        if (!Module::isEnabled($module->name)) {
            return false;
        }

        /**
         * @var Maintenance $maintenance
         */
        $maintenance = $module->get('onlineshopmodule.module.vatnumber.maintenance');

        $result = $maintenance->resetHooks();
        $result = $maintenance->resetSql() && $result;

        return (bool) $result;
    } catch (Exception $e) {
        /* @phpstan-ignore property.notFound */
        $module->getLogger()->upgrade->error($e->getMessage());

        return false;
    }
}
