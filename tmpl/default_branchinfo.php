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

echo '<div class="ph-cb"></div>';
echo '<div class="ph-checkout-shipping-info-box ph-checkout-ppl-info-box">';

$name = '';
if (!empty($params['name'])) {
    $name .= $params['name'];
}

if (!empty($params['street'])) {
    if ($name !== '') { $name .= ', '; }
    $name .= $params['street'];
}

if (!empty($params['zip'])) {
    if ($name !== '') { $name .= ', '; }
    $name .= $params['zip'];
}

if (!empty($params['city'])) {
    if ($name !== '') { $name .= ' '; }
    $name .= $params['city'];
}

if ($name !== '') {
    echo '<div class="ph-checkout-ppl-info-name">' . htmlspecialchars($name, ENT_QUOTES) . '</div>';
}

if (
    !empty($paramsMethod['display_opening_hours']) &&
    $paramsMethod['display_opening_hours'] == 1 &&
    !empty($params['opening_hours'])
) {
    $ohHtml = '';
    $oh = json_decode($params['opening_hours'], true);
    
    if (is_array($oh)) {
        // Map PPL day codes to Joomla language constants
        $dayMap = [
            'Mon' => 'MONDAY',
            'Tue' => 'TUESDAY',
            'Wed' => 'WEDNESDAY',
            'Thu' => 'THURSDAY',
            'Fri' => 'FRIDAY',
            'Sat' => 'SATURDAY',
            'Sun' => 'SUNDAY'
        ];

        foreach ($oh as $row) {
            $parts = explode(';', $row);
            if (count($parts) >= 3) {
                $dayName = Text::_($dayMap[$parts[0]] ?? $parts[0]);
                $times = [];
                for ($i = 1; $i < count($parts); $i += 2) {
                    if (isset($parts[$i], $parts[$i+1]) && $parts[$i] !== '' && $parts[$i+1] !== '') {
                        $times[] = $parts[$i] . ' - ' . $parts[$i+1];
                    }
                }
                if (!empty($times)) {
                    $ohHtml .= '<div><div>' . $dayName . '</div><div>' . implode(', ', $times) . '</div></div>';
                }
            }
        }
    } else {
        // Fallback for non-JSON content
        $ohHtml = htmlspecialchars($params['opening_hours'], ENT_QUOTES);
    }

    if ($ohHtml !== '') {
        echo '<div class="ph-checkout-ppl-info-opening-hours">' . $ohHtml . '</div>';
    }
}

echo '</div>';
