<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

namespace Onlineshopmodule\PrestaShop\Module\Vatnumber\Traits;

use Onlineshopmodule\PrestaShop\Module\Vatnumber\Model\OrderTaxNotice;

trait ModuleHookTrait
{
    public function hookTaxManager($args)
    {
        return parent::hookTaxManager($args);
    }

    public function hookActionValidateOrder($params)
    {
        if (
            empty($params['order'])
            || !($params['order'] instanceof \Order)
        ) {
            return;
        }

        OrderTaxNotice::saveForOrder($params['order']);
    }

    public function hookDisplayInvoiceLegalFreeText($params)
    {
        if (
            empty($params['order'])
            || !($params['order'] instanceof \Order)
        ) {
            return '';
        }

        $order = $params['order'];
        $notice = OrderTaxNotice::findByOrderId((int) $order->id);

        if (!$notice || $notice->getSource() === '') {
            return '';
        }

        $language = new \Language((int) $order->id_lang);
        $locale = \Validate::isLoadedObject($language) ? (string) $language->locale : null;
        $text = $this->trans($notice->getSource(), [], 'Modules.Gcvatnumber.Admin', $locale ?: null);
        $legal = trim((string) \Configuration::get(
            'PS_INVOICE_LEGAL_FREE_TEXT',
            (int) $order->id_lang,
            null,
            (int) $order->id_shop
        ));

        if ($legal !== '') {
            return $text . "\n\n" . $legal;
        }

        return $text;
    }

    public function hookActionFrontControllerSetVariables($params)
    {
        try {
            $idAddress = (int) \Context::getContext()->cart->{\Configuration::get('PS_TAX_ADDRESS_TYPE')};
            $address = new \Address($idAddress);

            $isB2b = false;

            if ($address instanceof \Address && \Validate::isLoadedObject($address)) {
                $isB2b = \VATNumberTaxManager::isAvailableForThisAddress($address);
            }
        } catch (\Exception $e) {
            return [];
        }

        return [
            'is_b2b' => $isB2b,
        ];
    }
}
