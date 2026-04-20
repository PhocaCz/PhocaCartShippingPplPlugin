<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

defined('_JEXEC') or die;

$eA         = [];
$price      = new PhocacartPrice();
$ordersSave = [];

if (!empty($orders)) {

    $senderName    = $paramsMethod->get('sender_name', '');
    $defaultWeight = $paramsMethod->get('default_weight', '');
    $saveChanges   = $paramsMethod->get('save_changes', 1);

    foreach ($orders as $k => $v) {

        $changeTotalPay    = '';
        $changeTotalWeight = '';

        $paramsShipping = json_decode($v->params_shipping);

        $id = (int)$v->id;

        $eA[$id][] = ['orderNumber' => $v->order_number];
        $eA[$id][] = ['senderLabel' => $senderName];

        // Recipient name — prefer shipping address, fall back to billing
        $eA[$id][] = $v->us1_name_first !== '' ? ['name'    => $v->us1_name_first] : ['name'    => $v->us0_name_first];
        $eA[$id][] = $v->us1_name_last  !== '' ? ['surname' => $v->us1_name_last]  : ['surname' => $v->us0_name_last];

        $company = $v->us1_company !== '' ? $v->us1_company : $v->us0_company;
        if ($company !== '') {
            $eA[$id][] = ['company' => $company];
        }

        $eA[$id][] = $v->us1_email !== '' ? ['emailAddress' => $v->us1_email] : ['emailAddress' => $v->us0_email];

        // Phone — first non-empty value
        $phones = [
            $v->us1_phone_mobile, $v->us1_phone_1, $v->us1_phone_2,
            $v->us0_phone_mobile, $v->us0_phone_1, $v->us0_phone_2,
        ];
        foreach ($phones as $phone) {
            if ($phone !== '') {
                $eA[$id][] = ['phoneNumber' => $phone];
                break;
            }
        }

        // Currency
        if ($v->currency_code !== '') {
            $eA[$id][] = ['currency' => $v->currency_code];
        }

        // COD (cash on delivery)
        $round = ($v->currency_code === 'EUR') ? 2 : 0;

        if (!empty($additionalParameters['totalPay'][$id])) {
            $changeTotalPay = round($additionalParameters['totalPay'][$id], $round);
        } else {
            $changeTotalPay = round($v->total_amount, $round);
        }
        $eA[$id][] = ['cod'   => $changeTotalPay];
        $eA[$id][] = ['value' => round($v->total_amount, $round)];

        // Weight
        $unitWeight       = $v->unit_weight;
        $weightKg         = $defaultWeight;
        $weightInUnit     = $defaultWeight;

        if (!empty($additionalParameters['totalWeight'][$id]) && (int)$additionalParameters['totalWeight'][$id] > 0) {
            $weightInUnit = $additionalParameters['totalWeight'][$id];
            $weightKg     = PhocacartUtils::convertWeightToKg($weightInUnit, $unitWeight);
        } elseif (isset($paramsShipping->total_weight) && $paramsShipping->total_weight > 0) {
            $weightInUnit = $paramsShipping->total_weight;
            $weightKg     = PhocacartUtils::convertWeightToKg($weightInUnit, $unitWeight);
        }

        if ($weightKg !== '' && $weightKg != 0) {
            $eA[$id][] = ['weightKg' => $weightKg];
        }
        $changeTotalWeight = $weightInUnit;

        // PPL pickup point destination
        $eA[$id][]['destination'] = [
            'code'    => isset($paramsShipping->id)     ? $paramsShipping->id     : '',
            'name'    => isset($paramsShipping->name)   ? $paramsShipping->name   : '',
            'street'  => isset($paramsShipping->street) ? $paramsShipping->street : '',
            'city'    => isset($paramsShipping->city)   ? $paramsShipping->city   : '',
            'zip'     => isset($paramsShipping->zip)    ? $paramsShipping->zip    : '',
            'country' => isset($paramsShipping->country)? $paramsShipping->country: '',
            'type'    => isset($paramsShipping->type)   ? $paramsShipping->type   : '',
        ];

        // Mark exported and optionally save user changes
        $paramsShipping->exported = 1;
        if ($saveChanges == 1) {
            $paramsShipping->totalPay    = $changeTotalPay;
            $paramsShipping->totalWeight = $changeTotalWeight;
        }

        $ordersSave[$id] = json_encode($paramsShipping);
    }

    // ── Build XML ────────────────────────────────────────────────────
    $t    = "\t";
    $oXml = [];

    if (!empty($eA)) {
        $oXml[] = '<parcels version="1">';

        foreach ($eA as $k => $v) {
            if (empty($v)) { continue; }

            $oXml[] = $t . '<parcel>';

            foreach ($v as $k2 => $v2) {
                if (isset($v2['destination'])) {
                    $oXml[] = $t . $t . '<destination>';
                    foreach ($v2['destination'] as $k3 => $v3) {
                        $oXml[] = $t . $t . $t . '<' . $k3 . '>' . htmlspecialchars((string)$v3, ENT_XML1) . '</' . $k3 . '>';
                    }
                    $oXml[] = $t . $t . '</destination>';
                } else {
                    $key    = key($v2);
                    $oXml[] = $t . $t . '<' . $key . '>' . htmlspecialchars((string)$v2[$key], ENT_XML1) . '</' . $key . '>';
                }
            }

            $oXml[] = $t . '</parcel>';
        }

        $oXml[] = '</parcels>';
    }

    if (!empty($oXml)) {
        $fileXml = implode("\n", $oXml);
        $date    = date('Y-m-d-H-i-s');

        // Persist user changes back to DB
        if (!empty($ordersSave)) {
            $db = Factory::getDBO();
            foreach ($ordersSave as $k => $v) {
                if ((int)$k > 0 && $v !== '') {
                    $query = 'UPDATE #__phocacart_orders SET'
                        . ' params_shipping = ' . $db->quote($v)
                        . ' WHERE id = ' . (int)$k;
                    $db->setQuery($query);
                    $db->execute();
                }
            }
        }

        PhocacartDownload::downloadContent(
            $fileXml, '', '',
            $date . '-' . Text::_('PLG_PCS_SHIPPING_PPL_EXPORT_FILENAME') . '.xml',
            'application/xml'
        );
        exit;
    }
}
