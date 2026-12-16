<?php
/**
 * Product page button – "ask about this product" link to WhatsApp.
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

class AdminWhatsAppProProductController extends ModuleAdminController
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
        $this->renderFormTabs('Product');
    }

    protected function getConfigTabs()
    {
        $agents = array(array('id_row' => 0, 'agent_name' => $this->l('اولین پشتیبان فعال')));
        foreach (WhatsAppProModel::getAgents() as $agent) {
            $agents[] = array('id_row' => (int)$agent['id_row'], 'agent_name' => $agent['agent_name']);
        }

        return array(
            array(
                'target' => 'button',
                'title'  => $this->l('دکمه صفحه محصول'),
                'submit' => 'RadiWhatsAppProduct',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('دکمه صفحه محصول'), 'icon' => 'icon-shopping-cart'),
                    'input'  => array(
                        array(
                            'type'    => 'switch',
                            'label'   => $this->l('نمایش دکمه'),
                            'name'    => 'rdwp_Button_Product',
                            'desc'    => $this->l('در هوک displayProductActions (کنار دکمه افزودن به سبد) نمایش داده می‌شود.'),
                            'is_bool' => true,
                            'values'  => $this->yesNo('p'),
                        ),
                        array(
                            'type'  => 'text',
                            'label' => $this->l('متن دکمه'),
                            'name'  => 'rdwp_Button_Product_Text',
                            'class' => 'fixed-width-xxl',
                        ),
                        array(
                            'type'  => 'textarea',
                            'label' => $this->l('متن پیام'),
                            'name'  => 'rdwp_Product_Message',
                            'rows'  => 4,
                            'class' => 'rdwp-message',
                            'desc'  => $this->l('متنی که در واتساپ مشتری آماده ارسال می‌شود. متغیرها:') . ' {product_name} {product_url} {price} {reference} {combination}. '
                                . $this->l('{product_url} لینک محصول است تا پشتیبان بداند پرسش درباره کدام کالاست. خطی که متغیرش خالی باشد حذف می‌شود.'),
                        ),
                        array(
                            'type'    => 'select',
                            'label'   => $this->l('پشتیبان'),
                            'name'    => 'rdwp_Select_Default_Employee',
                            'desc'    => $this->l('پیام به واتساپ این پشتیبان فرستاده می‌شود. اگر غیرفعال یا حذف شود، یا «اولین پشتیبان فعال» انتخاب شده باشد، اولین پشتیبانی که در ساعت کاری است جای او را می‌گیرد.'),
                            'options' => array('query' => $agents, 'id' => 'id_row', 'name' => 'agent_name'),
                        ),
                    ),
                    'submit' => array('title' => $this->l('ذخیره'), 'class' => 'btn btn-default pull-right'),
                ))),
            ),
        );
    }
}
