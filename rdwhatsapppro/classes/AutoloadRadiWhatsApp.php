<?php
/**
 * Autoload – every module class is required here
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'rdwhatsapppro/classes/RadiWhatsAppHelper.php';
require_once _PS_MODULE_DIR_ . 'rdwhatsapppro/classes/RadiWhatsAppFormTabs.php';
require_once _PS_MODULE_DIR_ . 'rdwhatsapppro/classes/WhatsAppProModel.php';

class AutoloadRadiWhatsApp
{
}
