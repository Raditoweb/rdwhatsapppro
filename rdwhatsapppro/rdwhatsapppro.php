<?php
/**
 * Radi WhatsApp (rdwhatsapppro) – floating WhatsApp chat box for PrestaShop
 *
 * @author    Raditoweb.com
 * @copyright Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/AutoloadRadiWhatsApp.php';
require_once dirname(__FILE__) . '/classes/RadiWhatsAppCore.php';

/** Main class name kept from the paid version (live shops). */
class RDWhatsAppPro extends RadiWhatsAppCore
{
}
