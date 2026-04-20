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

$id = (int)$item->id;
$idCheckbox = 'phshippingopt' . $id;
$s          = PhocacartRenderStyle::getStyles();

$oParams = Joomla\CMS\Factory::getDocument()->getScriptOptions('phParamsPlgPcsPpl');
$language = $oParams[$id]['language'] ?? 'cs';
$country = $oParams[$id]['country'] ?? 'cz';

$dataAttrs  = ' data-mode="default"';
$dataAttrs .= ' data-language="' . htmlspecialchars($language, ENT_QUOTES) . '"';
$dataAttrs .= ' data-country="' . htmlspecialchars($country, ENT_QUOTES) . '"';

if (!empty($oParams[$id]['initial_filters'])) {
    $dataAttrs .= ' data-initial-filters="' . htmlspecialchars($oParams[$id]['initial_filters'], ENT_QUOTES) . '"';
}
?>
<div class="ph-checkout-shipping-additional-info ph-checkout-ppl-box">
    <a href="#" 
        data-bs-target="#phPcsPplPopup<?php echo $id ?>"
        data-bs-toggle="modal"
        class="ph-btn btn ph-btn-ppl-select-pickup-point"
        role="button"
        title="<?php echo Text::_('PLG_PCS_SHIPPING_PPL_SELECT_PICKUP_POINT'); ?>"
        onclick="phSetPplCheckboxActive('<?php echo $idCheckbox ?>'); phOpenPplModal(<?php echo $id ?>);"
    ><?php echo Text::_('PLG_PCS_SHIPPING_PPL_SELECT_PICKUP_POINT'); ?></a>

    <input type="hidden" id="ppl-checkbox-id-<?php echo $id ?>" value="<?php echo $idCheckbox ?>">

    <div class="ph-checkout-ppl-info-container">
        <div class="ph-checkout-ppl-info-label"><?php echo Text::_('PLG_PCS_SHIPPING_PPL_SELECTED_POINT'); ?>:</div>
        <div class="ph-checkout-shipping-info-box ph-checkout-ppl-info-box" id="ppl-point-info-<?php echo $id ?>"><?php echo Text::_('PLG_PCS_SHIPPING_PPL_NONE'); ?></div>
        <?php
        if (!empty($oParams[$id]['fields'])) {
            foreach ($oParams[$id]['fields'] as $k => $v) {
                echo '<input type="hidden" id="ppl-field-' . $v . '-' . $id . '" name="phshippingmethodfield[' . $id . '][' . $v . ']" value="" />';
            }
        }
        ?>
    </div>
</div>

<div id="phPcsPplPopup<?php echo $id ?>" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo PhocacartRenderIcon::icon($s['i']['marker'], '', ' ') . Text::_('PLG_PCS_SHIPPING_PPL_SELECT_PICKUP_POINT'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="min-height: 600px;">
                <div id="ppl-parcelshop-map-<?php echo $id ?>" class="ppl-map-instance" <?php echo $dataAttrs ?> style="display:block; min-height:600px;"></div>
            </div>
        </div>
    </div>
</div>
