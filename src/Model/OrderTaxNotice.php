<?php

/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */

namespace Onlineshopmodule\PrestaShop\Module\Vatnumber\Model;

use Onlineshopmodule\PrestaShop\Module\Vatnumber\B2BIdentifier;
use Onlineshopmodule\PrestaShop\Module\Vatnumber\B2BIdentifierException;
use Onlineshopmodule\PrestaShop\Module\Vatnumber\B2BIdentifierFactory;

class OrderTaxNotice extends \ObjectModel
{
    /** @var int */
    public $id_order;

    /** @var string */
    public $notice;

    public static $definition = [
        'table' => 'gc_vatnumber_order_tax',
        'primary' => 'id_gc_vatnumber_order_tax',
        'fields' => [
            'id_order' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'notice' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 16],
        ],
    ];

    public static function saveForOrder(\Order $order): bool
    {
        try {
            if (self::findByOrderId((int) $order->id)) {
                return true;
            }

            if (round((float) $order->total_paid_tax_incl - (float) $order->total_paid_tax_excl, 2) !== 0.0) {
                return false;
            }

            $noticeCode = self::noticeCodeForOrder($order);

            if ($noticeCode === null) {
                return false;
            }

            $notice = new self();
            $notice->id_order = (int) $order->id;
            $notice->notice = $noticeCode;

            return (bool) $notice->add();
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function findByOrderId(int $orderId): ?self
    {
        if ($orderId <= 0) {
            return null;
        }

        $query = new \DbQuery();
        $query->select(self::$definition['primary']);
        $query->from(self::$definition['table']);
        $query->where('id_order = ' . (int) $orderId);

        try {
            $id = (int) \Db::getInstance()->getValue($query);
        } catch (\Exception $e) {
            return null;
        }

        if ($id <= 0) {
            return null;
        }

        $notice = new self($id);

        return \Validate::isLoadedObject($notice) ? $notice : null;
    }

    public function getSource(): string
    {
        $sources = [
            B2BIdentifier::NOTICE_INTRA_EU => 'Tax-exempt intra-Community supply.',
            B2BIdentifier::NOTICE_EXPORT => 'Tax-exempt export delivery.',
        ];

        return $sources[$this->notice] ?? '';
    }

    private static function noticeCodeForOrder(\Order $order): ?string
    {
        $addressType = (string) \Configuration::get('PS_TAX_ADDRESS_TYPE');
        $addressId = property_exists($order, $addressType) ? (int) $order->{$addressType} : 0;
        $address = new \Address($addressId);

        if (!\Validate::isLoadedObject($address)) {
            return null;
        }

        try {
            $identifier = (new B2BIdentifierFactory(
                json_decode(\Configuration::get('GC_VATNUMBER_HOME_COUNTRY', null, null, (int) $order->id_shop), true),
                json_decode(\Configuration::get('GC_VATNUMBER_EU_COUNTRIES', null, null, (int) $order->id_shop), true)
            ))->getB2BIdentifierForAddress($address);

            return $identifier->exemptionNotice();
        } catch (B2BIdentifierException $e) {
            return null;
        }
    }
}
