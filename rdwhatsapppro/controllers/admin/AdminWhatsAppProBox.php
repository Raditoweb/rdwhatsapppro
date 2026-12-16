<?php
/**
 * Chat box – texts, auto open, button position and the pages it is shown on.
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

class AdminWhatsAppProBoxController extends ModuleAdminController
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
        $this->renderFormTabs('Box');
    }

    protected function getConfigTabs()
    {
        $save = array('title' => $this->l('ذخیره'), 'class' => 'btn btn-default pull-right');
        return array(
            array(
                'target' => 'texts',
                'title'  => $this->l('متن جعبه'),
                'submit' => 'RadiWhatsAppBoxTexts',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('متن جعبه'), 'icon' => 'icon-font'),
                    'input'  => array(
                        array(
                            'type'  => 'text',
                            'label' => $this->l('عنوان'),
                            'name'  => 'rdwp_title_box',
                            'class' => 'fixed-width-xxl',
                            'desc'  => $this->l('بالای جعبه نمایش داده می‌شود؛ مثلاً «پشتیبانی فروشگاه».'),
                        ),
                        array(
                            'type'  => 'text',
                            'label' => $this->l('توضیح کوتاه'),
                            'name'  => 'rdwp_sub_title_box',
                            'class' => 'fixed-width-xxl',
                            'desc'  => $this->l('زیر عنوان؛ مثلاً ساعت کاری پشتیبانی. خالی بگذارید تا نمایش داده نشود.'),
                        ),
                    ),
                    'submit' => $save,
                ))),
            ),
            array(
                'target' => 'greeting',
                'title'  => $this->l('پیام خوش‌آمد'),
                'submit' => 'RadiWhatsAppBoxGreeting',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('پیام خوش‌آمد'), 'icon' => 'icon-comment'),
                    'input'  => array(
                        array(
                            'type'    => 'switch',
                            'label'   => $this->l('نمایش پیام خوش‌آمد'),
                            'name'    => 'rdwp_greeting_active',
                            'desc'    => $this->l('یک حباب کوچک کنار دکمه واتساپ؛ با کلیک روی آن جعبه باز می‌شود. در هر بار بازدید فقط یک بار نمایش داده می‌شود.'),
                            'is_bool' => true,
                            'values'  => $this->yesNo('g'),
                        ),
                        array(
                            'type'  => 'text',
                            'label' => $this->l('متن پیام'),
                            'name'  => 'rdwp_greeting_text',
                            'class' => 'fixed-width-xxl',
                            'desc'  => $this->l('کوتاه باشد؛ مثلاً «سلام! سوالی دارید؟ در واتساپ پاسخ می‌دهیم.»'),
                        ),
                        array(
                            'type'   => 'text',
                            'label'  => $this->l('تأخیر نمایش'),
                            'name'   => 'rdwp_greeting_delay',
                            'suffix' => $this->l('میلی‌ثانیه'),
                            'class'  => 'fixed-width-md',
                            'desc'   => $this->l('هر ۱۰۰۰ میلی‌ثانیه برابر ۱ ثانیه است. اگر جعبه زودتر باز شود (خودکار یا با کلیک)، این پیام دیگر نمایش داده نمی‌شود.'),
                        ),
                    ),
                    'submit' => $save,
                ))),
            ),
            array(
                'target' => 'offline',
                'title'  => $this->l('پشتیبان آفلاین'),
                'submit' => 'RadiWhatsAppBoxOffline',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('پشتیبان بیرون از ساعت کاری'), 'icon' => 'icon-moon'),
                    'input'  => array(
                        array(
                            'type'    => 'select',
                            'label'   => $this->l('نمایش در جعبه'),
                            'name'    => 'rdwp_offline_mode',
                            'desc'    => $this->l('ساعت کاری هر پشتیبان در بخش «پشتیبان‌ها» تعیین می‌شود. پیام به پشتیبان آفلاین هم در واتساپ می‌رسد و بعداً پاسخ داده می‌شود.'),
                            'options' => array(
                                'query' => array(
                                    array('id' => 0, 'name' => $this->l('کم‌رنگ، با زمان پاسخ‌گویی بعدی')),
                                    array('id' => 1, 'name' => $this->l('پنهان')),
                                ),
                                'id'   => 'id',
                                'name' => 'name',
                            ),
                        ),
                    ),
                    'submit' => $save,
                ))),
            ),
            array(
                'target' => 'auto',
                'title'  => $this->l('باز شدن خودکار'),
                'submit' => 'RadiWhatsAppBoxAuto',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('باز شدن خودکار'), 'icon' => 'icon-time'),
                    'input'  => array(
                        array(
                            'type'    => 'switch',
                            'label'   => $this->l('باز شدن خودکار جعبه'),
                            'name'    => 'rdwp_active_timer',
                            'desc'    => $this->l('جعبه گفت‌وگو چند لحظه بعد از باز شدن صفحه، خودش باز می‌شود.'),
                            'is_bool' => true,
                            'values'  => $this->yesNo('t'),
                        ),
                        array(
                            'type'   => 'text',
                            'label'  => $this->l('تأخیر باز شدن'),
                            'name'   => 'rdwp_timer_box',
                            'suffix' => $this->l('میلی‌ثانیه'),
                            'class'  => 'fixed-width-md',
                            'desc'   => $this->l('هر ۱۰۰۰ میلی‌ثانیه برابر ۱ ثانیه است.'),
                        ),
                        array(
                            'type'    => 'switch',
                            'label'   => $this->l('فقط یک بار باز شود'),
                            'name'    => 'rdwp_active_cookie',
                            'desc'    => $this->l('بعد از اولین بار، تا پایان مدت زیر برای همان بازدیدکننده خودکار باز نمی‌شود.'),
                            'is_bool' => true,
                            'values'  => $this->yesNo('c'),
                        ),
                        array(
                            'type'   => 'text',
                            'label'  => $this->l('مدت'),
                            'name'   => 'rdwp_exp_cookie',
                            'suffix' => $this->l('روز'),
                            'class'  => 'fixed-width-sm',
                        ),
                    ),
                    'submit' => $save,
                ))),
            ),
            array(
                'target' => 'position',
                'title'  => $this->l('جای دکمه'),
                'submit' => 'RadiWhatsAppBoxPosition',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('جای دکمه واتساپ'), 'icon' => 'icon-move'),
                    'input'  => array(
                        array(
                            'type'    => 'select',
                            'label'   => $this->l('سمت'),
                            'name'    => 'rdwp_position_icon',
                            'options' => array(
                                'query' => array(
                                    array('id' => 1, 'name' => $this->l('راست صفحه')),
                                    array('id' => 0, 'name' => $this->l('چپ صفحه')),
                                ),
                                'id'   => 'id',
                                'name' => 'name',
                            ),
                        ),
                        array(
                            'type'   => 'text',
                            'label'  => $this->l('فاصله از کناره'),
                            'name'   => 'rdwp_side_space',
                            'suffix' => 'px',
                            'class'  => 'fixed-width-sm',
                        ),
                        array(
                            'type'   => 'text',
                            'label'  => $this->l('فاصله از پایین'),
                            'name'   => 'rdwp_bottom_space',
                            'suffix' => 'px',
                            'class'  => 'fixed-width-sm',
                            'desc'   => $this->l('اگر دکمه روی دکمه‌های دیگر قالب (مثل بازگشت به بالا) افتاد، این فاصله را بیشتر کنید.'),
                        ),
                    ),
                    'submit' => $save,
                ))),
            ),
            array(
                'target' => 'pages',
                'title'  => $this->l('صفحه‌ها'),
                'submit' => 'RadiWhatsAppBoxPages',
                'form'   => array(array('form' => array(
                    'legend' => array('title' => $this->l('صفحه‌هایی که جعبه در آن‌ها دیده می‌شود'), 'icon' => 'icon-file'),
                    'input'  => array(
                        $this->pageSwitch('rdwp_display_on_index', $this->l('صفحه اصلی')),
                        $this->pageSwitch('rdwp_display_on_product', $this->l('صفحه محصول')),
                        $this->pageSwitch('rdwp_display_on_category', $this->l('دسته‌بندی‌ها')),
                        $this->pageSwitch('rdwp_display_on_cms', $this->l('صفحه‌های محتوایی (CMS)')),
                        $this->pageSwitch('rdwp_display_on_cart', $this->l('سبد خرید')),
                    ),
                    'submit' => $save,
                ))),
            ),
        );
    }

    protected function pageSwitch($name, $label)
    {
        return array(
            'type'    => 'switch',
            'label'   => $label,
            'name'    => $name,
            'is_bool' => true,
            'values'  => $this->yesNo($name),
        );
    }
}
