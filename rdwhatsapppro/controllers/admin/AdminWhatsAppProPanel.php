<?php
/**
 * Panel – first page of the module (dashboard): status, one card per section, intro.
 * Local only, no remote call.
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}
if (!class_exists('RadiWhatsAppHelper', false)) {
    require_once _PS_MODULE_DIR_ . 'rdwhatsapppro/classes/AutoloadRadiWhatsApp.php';
}

class AdminWhatsAppProPanelController extends ModuleAdminController
{
    use RadiWhatsAppAdminCompat;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->lang = false;
        parent::__construct();
    }

    public function initContent()
    {
        parent::initContent();
        RadiWhatsAppHelper::MainDetailModule($this->module, 'Panel');

        // No active agent = nothing is shown in the shop: say so on the dashboard.
        $extra = '';
        if (!WhatsAppProModel::getAgents()) {
            $tabs = $this->module->TabsModule();
            $extra = $this->module->displayWarning(sprintf(
                $this->l('هنوز هیچ پشتیبان فعالی ثبت نشده و جعبه واتساپ در فروشگاه دیده نمی‌شود. از بخش %s یک پشتیبان اضافه کنید.'),
                '<a href="' . htmlspecialchars($tabs['Agent']['link'], ENT_QUOTES, 'UTF-8') . '">' . $this->l('پشتیبان‌ها') . '</a>'
            ));
        }

        $this->context->smarty->assign('ValueTab', RadiWhatsAppHelper::renderDashboard($this->module, $extra));
        $content = $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->module->name . '/core/views/templates/modulePanel.tpl');
        $this->context->smarty->assign(array('content' => $content));
    }
}
