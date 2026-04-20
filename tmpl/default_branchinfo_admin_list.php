<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\Language\Text;

defined('_JEXEC') or die;

// ── PICKUP POINT NAME ────────────────────────────────────────────────
$name = '';
if (!empty($paramsShipping['name'])) {
    $name .= $paramsShipping['name'];
}
if (!empty($paramsShipping['street'])) {
    if ($name !== '') { $name .= ', '; }
    $name .= $paramsShipping['street'];
}
if (!empty($paramsShipping['zip'])) {
    if ($name !== '') { $name .= ', '; }
    $name .= $paramsShipping['zip'];
}
if (!empty($paramsShipping['city'])) {
    if ($name !== '') { $name .= ' '; }
    $name .= $paramsShipping['city'];
}

// PPL pickup point code (id field)
$code = !empty($paramsShipping['id']) ? ' (' . htmlspecialchars($paramsShipping['id'], ENT_QUOTES) . ')' : '';

echo '<div><b>' . Text::_('PLG_PCS_SHIPPING_PPL_PICK_UP_POINT') . ':</b> '
    . htmlspecialchars($name, ENT_QUOTES) . $code . '</div>';

// ── TYPE ──────────────────────────────────────────────────────────────
if (!empty($paramsShipping['type'])) {
    echo '<div><b>' . Text::_('PLG_PCS_SHIPPING_PPL_TYPE') . ':</b> '
        . htmlspecialchars($paramsShipping['type'], ENT_QUOTES) . '</div>';
}

// ── EXPORTED ─────────────────────────────────────────────────────────
if (!empty($paramsShipping['exported']) && $paramsShipping['exported'] == 1) {
    $exported = '<div class="badge bg-success">' . Text::_('PLG_PCS_SHIPPING_PPL_YES') . '</div>';
} else {
    $exported = '<div class="badge bg-danger">' . Text::_('PLG_PCS_SHIPPING_PPL_NO') . '</div>';
}
echo '<div><b>' . Text::_('PLG_PCS_SHIPPING_PPL_EXPORTED') . ':</b> ' . $exported . '</div>';

// ── COD / TO PAY ─────────────────────────────────────────────────────
$totalPay = $item->total_amount;
$round    = ($item->currency_code === 'EUR') ? 2 : 0;
$totalPay = round($totalPay, $round);

$paymentZero    = $paramsMethod->get('payment_zero', []);
$paymentMessage = [];

if (isset($item->payment_id) && in_array($item->payment_id, $paymentZero)) {
    $totalPay         = 0;
    $paymentMessage[] = Text::_('COM_PHOCACART_PAYMENT_METHOD');
}

$statusZero = $paramsMethod->get('status_zero', []);
if (isset($item->status_id) && in_array($item->status_id, $statusZero)) {
    $totalPay         = 0;
    $paymentMessage[] = Text::_('COM_PHOCACART_ORDER_STATUS');
}

if (!empty($paramsShipping['totalPay']) && $paramsShipping['totalPay'] !== '') {
    $totalPay         = $paramsShipping['totalPay'];
    $paymentMessage[] = Text::_('PLG_PCS_SHIPPING_PPL_CUSTOM_CHANGE');
}

$paymentMessageOutput = '';
if (!empty($paymentMessage)) {
    $paymentMessageOutput = ' (' . Text::_('PLG_PCS_SHIPPING_PPL_PRICE_AFFECTED_BY') . ': ' . implode(', ', $paymentMessage) . ')';
}

echo '<div><b class="ph-order-info-box-label">' . Text::_('PLG_PCS_SHIPPING_PPL_TO_PAY') . ':</b> ';
echo '<input class="form-control" autocomplete="off" type="text" id="totalPay' . $item->id . '" name="totalPay[' . $item->id . ']" value="' . $totalPay . '"> '
    . $item->currency_code . $paymentMessageOutput;
echo '</div>';

// ── WEIGHT ───────────────────────────────────────────────────────────
$totalWeight   = '';
$defaultWeight = $paramsMethod->get('default_weight', 0);
$unit          = '';
$maxWeight     = '';

if (isset($paramsShipping['total_weight'])) {

    if (!empty($item->unit_weight)) {
        $unit = ' ' . $item->unit_weight;
    }

    if (!empty($paramsShipping['maxWeight'])) {
        $maxWeight = ' (' . Text::_('PLG_PCS_SHIPPING_PPL_MAXIMUM_WEIGHT') . ': '
            . $paramsShipping['maxWeight'] . ' ' . Text::_('PLG_PCS_SHIPPING_PPL_KG') . ')';
    }

    $totalWeight = $paramsShipping['total_weight'];
    if ($defaultWeight > 0 && ($paramsShipping['total_weight'] == 0 || $paramsShipping['total_weight'] === '')) {
        $totalWeight = $defaultWeight;
        $totalWeight = PhocaCartUtils::convertWeightFromKg($totalWeight, $item->unit_weight);
    }
}

if (!empty($paramsShipping['totalWeight']) && $paramsShipping['totalWeight'] !== '') {
    $totalWeight = $paramsShipping['totalWeight'];
}

echo '<div><b class="ph-order-info-box-label">' . Text::_('PLG_PCS_SHIPPING_PPL_WEIGHT') . ':</b> ';
echo '<input class="form-control" autocomplete="off" type="text" id="totalWeight' . $item->id . '" name="totalWeight[' . $item->id . ']" value="' . $totalWeight . '">';
echo $unit . $maxWeight;
echo '</div>';
