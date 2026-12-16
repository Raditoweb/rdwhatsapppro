<?php
/**
 * Setting – general settings only: module on/off, error log, remove data on uninstall.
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

class AdminWhatsAppProSettingController extends ModuleAdminController
{
    use RadiWhatsAppAdminCompat;
    use RadiWhatsAppFormTabs;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->lang = false;
        parent::__construct();
    }

    public function initContent()
    {
        parent::initContent();
        $this->renderFormTabs('Setting');
    }

    protected function getConfigTabs()
    {
        $conf = $this->module->_conf;
        return array(
            array(
                'target' => 'general',
                'title'  => $this->l('تنظیمات عمومی'),
                'submit' => 'RadiWhatsAppGeneral',
                'form'   => array(array(
                    'form' => array(
                        'legend' => array('title' => $this->l('تنظیمات عمومی'), 'icon' => 'icon-cogs'),
                        'input'  => array(
                            array(
                                'type'    => 'switch',
                                'label'   => $this->l('فعال بودن ماژول'),
                                'name'    => $conf . '_ActiveModule',
                                'desc'    => $this->l('در صورت غیرفعال بودن، جعبه واتساپ و دکمه صفحه محصول در فروشگاه نمایش داده نمی‌شوند.'),
                                'is_bool' => true,
                                'values'  => $this->yesNo('a'),
                            ),
                            array(
                                'type'    => 'switch',
                                'label'   => $this->l('ثبت لاگ خطا'),
                                'name'    => $conf . '_SetErrorLog',
                                'desc'    => $this->l('رویدادها و خطاها در فایل لاگ داخل پوشه ماژول نوشته می‌شوند.'),
                                'is_bool' => true,
                                'values'  => $this->yesNo('l'),
                            ),
                            array(
                                'type'    => 'switch',
                                'label'   => $this->l('حذف داده هنگام حذف ماژول'),
                                'name'    => $conf . '_RemoveDataOnUninstall',
                                'desc'    => $this->l('با حذف ماژول، پشتیبان‌ها، تصاویرشان و تنظیمات ذخیره‌شده نیز پاک می‌شوند.'),
                                'is_bool' => true,
                                'values'  => $this->yesNo('r'),
                            ),
                        ),
                        'submit' => array('title' => $this->l('ذخیره'), 'class' => 'btn btn-default pull-right'),
                    ),
                )),
            ),
        );
    }
}
