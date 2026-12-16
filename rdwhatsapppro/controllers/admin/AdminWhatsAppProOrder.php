<?php
/**
 * Order tracking button – "track my order on WhatsApp" on the order confirmation
 * page and in the customer's order detail.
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

class AdminWhatsAppProOrderController extends ModuleAdminController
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
        $this->renderFormTabs('Order');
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
                'title'  => $this->l('دکمه پیگیری سفارش'),
                'submit' => 'RadiWhatsAppOrder',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('دکمه پیگیری سفارش'), 'icon' => 'icon-truck'),
                    'input'  => array(
                        array(
                            'type'    => 'switch',
                            'label'   => $this->l('نمایش دکمه'),
                            'name'    => 'rdwp_Button_Order',
                            'desc'    => $this->l('در صفحه تأیید سفارش (هوک displayOrderConfirmation) و جزئیات سفارش در حساب مشتری و پیگیری سفارش مهمان (هوک displayOrderDetail) نمایش داده می‌شود.'),
                            'is_bool' => true,
                            'values'  => $this->yesNo('o'),
                        ),
                        array(
                            'type'  => 'text',
                            'label' => $this->l('متن دکمه'),
                            'name'  => 'rdwp_Button_Order_Text',
                            'class' => 'fixed-width-xxl',
                        ),
                        array(
                            'type'  => 'textarea',
                            'label' => $this->l('متن پیام'),
                            'name'  => 'rdwp_Order_Message',
                            'rows'  => 3,
                            'desc'  => $this->l('متغیرها:') . ' {order_reference} {order_id} {order_total} {customer_name}. '
                                . $this->l('شماره سفارش خودکار در پیام قرار می‌گیرد تا پشتیبان لازم نباشد آن را بپرسد.'),
                        ),
                        array(
                            'type'    => 'select',
                            'label'   => $this->l('پشتیبان'),
                            'name'    => 'rdwp_Order_Agent',
                            'desc'    => $this->l('مثلاً پشتیبان بخش ارسال. اگر غیرفعال یا حذف شود، اولین پشتیبانی که در ساعت کاری است جای او را می‌گیرد.'),
                            'options' => array('query' => $agents, 'id' => 'id_row', 'name' => 'agent_name'),
                        ),
                    ),
                    'submit' => array('title' => $this->l('ذخیره'), 'class' => 'btn btn-default pull-right'),
                ))),
            ),
        );
    }
}
