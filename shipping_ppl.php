<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Filter\InputFilter;
use Joomla\Registry\Registry;

defined('_JEXEC') or die;
jimport('joomla.plugin.plugin');
jimport('joomla.filesystem.file');
jimport('joomla.html.parameter');

if (file_exists(JPATH_ADMINISTRATOR . '/components/com_phocacart/libraries/bootstrap.php')) {
    // Joomla 5 and newer
    require_once(JPATH_ADMINISTRATOR . '/components/com_phocacart/libraries/bootstrap.php');
} else {
    // Joomla 4
    JLoader::registerPrefix('Phocacart', JPATH_ADMINISTRATOR . '/components/com_phocacart/libraries/phocacart');
}

class plgPCSShipping_Ppl extends CMSPlugin
{
    protected $name = 'shipping_ppl';

    function __construct(&$subject, $config) {
        parent::__construct($subject, $config);
        $this->loadLanguage();
    }

    /* Export Shipping Branch Info */
    function onPCSexportShippingBranchInfo($context, $orderIds, $shippingInfo, $eventData) {

        if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $this->name) {
            return false;
        }

        $paramsMethod = $shippingInfo->params;

        $registry = new Registry;
        $registry->loadString($paramsMethod);
        $paramsMethod = $registry;

        /* Specific parameters set by users in orders view */
        $additionalParameters = [];
        $additionalParameters['default_weight'] = Factory::getApplication()->input->get('default_weight', '');
        $additionalParameters['totalWeight']    = Factory::getApplication()->input->get('totalWeight', '');
        $additionalParameters['totalPay']       = Factory::getApplication()->input->get('totalPay', '');

        $o = '';
        if (!empty($orderIds)) {

            $db = Factory::getDBO();

            $wheres   = [];
            $wheres[] = 'o.id IN (' . implode(',', array_values($orderIds)) . ')';

            $query = ' SELECT DISTINCT o.*,'
                . ' os.title AS status_title,'
                . ' t.amount AS total_amount,'
                . ' s.id AS shippingid, s.title AS shippingtitle, s.tracking_link as shippingtrackinglink, s.tracking_description as shippingtrackingdescription, os.orders_view_display as ordersviewdisplay,'
                . ' us0.name_first as us0_name_first, us0.name_last as us0_name_last, us0.company as us0_company, us0.email as us0_email, us0.phone_1 as us0_phone_1, us0.phone_2 as us0_phone_2, us0.phone_mobile as us0_phone_mobile, us0.address_1 as us0_address_1, us0.city as us0_city, us0.zip as us0_zip, us0.country as us0_country,'
                . ' us1.name_first as us1_name_first, us1.name_last as us1_name_last, us1.company as us1_company, us1.email as us1_email, us1.phone_1 as us1_phone_1, us1.phone_2 as us1_phone_2, us1.phone_mobile as us1_phone_mobile, us1.address_1 as us1_address_1, us1.city as us1_city, us1.zip as us1_zip, us1.country as us1_country'
                . ' FROM #__phocacart_orders AS o'
                . ' LEFT JOIN #__phocacart_order_statuses AS os ON os.id = o.status_id'
                . ' LEFT JOIN #__phocacart_order_total AS t ON o.id = t.order_id AND t.type = \'brutto\''
                . ' LEFT JOIN #__phocacart_shipping_methods AS s ON s.id = o.shipping_id'
                . ' LEFT JOIN #__phocacart_order_users AS us0 ON o.id=us0.order_id AND us0.type = 0'
                . ' LEFT JOIN #__phocacart_order_users AS us1 ON o.id=us1.order_id AND us1.type = 1'
                . ' WHERE ' . implode(' AND ', $wheres)
                . ' GROUP BY o.id'
                . ' ORDER BY o.id';

            $db->setQuery($query);
            $orders = $db->loadObjectList();

            $path = PluginHelper::getLayoutPath('pcs', 'shipping_ppl', 'default_branchinfo_export');

            ob_start();
            include $path;
            $o = ob_get_clean();
        }

        return $o;
    }

    /* Order edit view - administration */
    function onPCSgetShippingBranchInfoAdminEdit($pid, $item, $eventData) {

        if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $this->name) {
            return false;
        }

        $output = [];
        return $output;
    }

    /* Order list view - administration */
    function onPCSgetShippingBranchInfoAdminList($pid, $item, $shippingInfo, $eventData) {

        if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $this->name) {
            return false;
        }

        $paramsShipping = json_decode($item->params_shipping, true);
        $paramsMethod   = $shippingInfo->params;

        $registry = new Registry;
        $registry->loadString($paramsMethod);
        $paramsMethod = $registry;

        $path = PluginHelper::getLayoutPath('pcs', 'shipping_ppl', 'default_branchinfo_admin_list');

        ob_start();
        include $path;
        $o = ob_get_clean();

        $output            = [];
        $output['content'] = $o;

        return $output;
    }

    /*
     * Render button + PPL map widget (embedded in a Phoca Cart Bootstrap/UIkit modal).
     *
     * PPL provides its own JS widget (https://www.ppl.cz/sources/map/main.js) which
     * renders an interactive map inside any HTML element with id="ppl-parcelshop-map".
     * The selected pickup point is returned via a custom DOM event "Ppl-parcelshop-map"
     * with the point data in event.detail.
     * We therefore do NOT use the iframe approach used by DPD/ČeskáPošta, but instead
     * inject the PPL <div> directly inside the Phoca Cart modal container and listen
     * for the PPL custom event to close the modal and populate the form fields.
     */
    function onPCSgetShippingBranches($context, &$item, $eventData) {

        if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $this->name) {
            return false;
        }

        $document = Factory::getDocument();
        $app      = Factory::getApplication();

        $registry = new Registry;
        $registry->loadString($item->params);
        $item->params = $registry;

        $pC = PhocacartUtils::getComponentParameters();

        $filter = new InputFilter();
        $id      = (int)$item->id;
        $oParams = [];
        $oParams[$id]['fields']                = $this->getBranchFields();
        $oParams[$id]['validate_pickup_point'] = $item->params->get('validate_pickup_point', 1);
        $oParams[$id]['display_opening_hours'] = $item->params->get('display_opening_hours', 0);
        $oParams[$id]['language']              = $item->params->get('language', 'cs');
        //$oParams[$id]['language']              = $filter->clean($oParams[$id]['language'], 'WORD');
        $oParams[$id]['country']               = $item->params->get('country', 'cz');
        //$oParams[$id]['country']               = $filter->clean($oParams[$id]['country'], 'WORD');
        $oParams[$id]['initial_filters']       = $item->params->get('initial_filters', '');
        $oParams[$id]['theme']                 = $pC->get('theme', 'bs5');

        $oLang = [
            'MONDAY'                                                  => Text::_('MONDAY'),
            'TUESDAY'                                                 => Text::_('TUESDAY'),
            'WEDNESDAY'                                               => Text::_('WEDNESDAY'),
            'THURSDAY'                                                => Text::_('THURSDAY'),
            'FRIDAY'                                                  => Text::_('FRIDAY'),
            'SATURDAY'                                                => Text::_('SATURDAY'),
            'SUNDAY'                                                  => Text::_('SUNDAY'),
            'PLG_PCS_SHIPPING_PPL_NONE'                               => Text::_('PLG_PCS_SHIPPING_PPL_NONE'),
            'PLG_PCS_SHIPPING_PPL_ERROR_PLEASE_SELECT_PICK_UP_POINT'  => Text::_('PLG_PCS_SHIPPING_PPL_ERROR_PLEASE_SELECT_PICK_UP_POINT'),
            'PLG_PCS_SHIPPING_PPL_SELECT_PICKUP_POINT'                => Text::_('PLG_PCS_SHIPPING_PPL_SELECT_PICKUP_POINT'),
            'PLG_PCS_SHIPPING_PPL_SELECTED_POINT'                     => Text::_('PLG_PCS_SHIPPING_PPL_SELECTED_POINT'),
            'PLG_PCS_SHIPPING_PPL_CHANGE_POINT'                       => Text::_('PLG_PCS_SHIPPING_PPL_CHANGE_POINT'),
        ];

        $document->addScriptOptions('phParamsPlgPcsPpl', $oParams);
        $document->addScriptOptions('phLangPlgPcsPpl', $oLang);

        $wa = $app->getDocument()->getWebAssetManager();

        // PPL's own map widget CSS loaded directly from PPL's CDN.
        $wa->registerAndUseStyle(
            'plg_pcs_shipping_ppl.ppl-map-ext-css',
            'https://www.ppl.cz/sources/map/main.css',
            ['version' => false, 'relative' => false]
        );

        // Plugin's own integration glue JS and CSS
        $wa->useScript('core')->registerAndUseScript(
            'plg_pcs_shipping_ppl.ppl-int',
            'media/plg_pcs_shipping_ppl/js/ppl.js',
            ['version' => 'auto']
        );
        $wa->registerAndUseStyle(
            'plg_pcs_shipping_ppl.ppl-css',
            'media/plg_pcs_shipping_ppl/css/ppl.css',
            ['version' => 'auto']
        );

        $path = PluginHelper::getLayoutPath('pcs', 'shipping_ppl', 'default_selectpoint');

        ob_start();
        include $path;
        $o = ob_get_clean();

        $output            = [];
        $output['content'] = $o;

        return $output;
    }

    /* Check all input branch form fields to protect database from saving wrong values */
    function onPCScheckShippingBranchFormFields($context, &$items, $shippingMethod, $eventData) {

        if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $this->name) {
            return false;
        }

        $fields = $this->getBranchFields();

        if (!empty($items)) {
            foreach ($items as $k => $v) {
                if (!in_array($k, $fields)) {
                    unset($items[$k]);
                } else {
                    if ($k == 'opening_hours') {
                        $items[$k] = PhocacartText::filterValue($v, 'text-div');
                    } else {
                        $items[$k] = PhocacartText::filterValue($v, 'text');
                    }
                }
            }
        }

        return true;
    }

    function onPCSgetShippingBranchInfo($context, $shippingMethod, $params, $eventData) {

        if (!isset($eventData['pluginname']) || isset($eventData['pluginname']) && $eventData['pluginname'] != $this->name) {
            return false;
        }

        $app = Factory::getApplication();
        $wa  = $app->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle(
            'plg_pcs_shipping_ppl.ppl-css',
            'media/plg_pcs_shipping_ppl/css/ppl.css',
            ['version' => 'auto']
        );

        $paramsMethod                          = [];
        $paramsMethod['display_opening_hours'] = $shippingMethod['params']->get('display_opening_hours', 0);

        $path = PluginHelper::getLayoutPath('pcs', 'shipping_ppl', 'default_branchinfo');

        ob_start();
        include $path;
        $o = ob_get_clean();

        $output            = [];
        $output['content'] = $o;

        return $output;
    }

    /*
     * Fields to store per order from the PPL widget event.detail object.
     * Property names match the keys returned by the PPL "Ppl-parcelshop-map" event.
     */
    function getBranchFields() {
        return [
            'id',            // PPL code, e.g. "KM12345"
            'name',
            'street',
            'city',
            'zip',
            'country',
            'phone',
            'email',
            'opening_hours',
            'latitude',
            'longitude',
            'type',          // "ParcelShop" | "ParcelBox"
        ];
    }
}
?>
