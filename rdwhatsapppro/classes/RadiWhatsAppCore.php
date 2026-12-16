<?php
/**
 * RadiWhatsAppCore – core of the "Radi WhatsApp" module
 *
 * Floating WhatsApp chat box with several agents, and a "ask about this product"
 * button on the product page.
 *
 * @author    Raditoweb.com
 * @copyright Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/AutoloadRadiWhatsApp.php';

class RadiWhatsAppCore extends Module
{

    /** Pages the chat box can be shown on: front controller => config key. */
    const PAGE_KEYS = array(
        'index'    => 'rdwp_display_on_index',
        'product'  => 'rdwp_display_on_product',
        'category' => 'rdwp_display_on_category',
        'cms'      => 'rdwp_display_on_cms',
        'cart'     => 'rdwp_display_on_cart',
    );

    // =========================================================================
    // 1) Identity
    // =========================================================================

    /** Parent menu title of the module */
    public $TitleTab = 'رادی واتساپ';

    /** Configuration key prefix (kept from the paid version: live shops keep their settings) */
    public $_conf = 'RadiWhatsApp';

    public $HelperFunction = 'RadiWhatsAppHelper';

    public $logFile;

    // =========================================================================
    // 2) Constructor
    // =========================================================================

    public function __construct()
    {
        $this->name = 'rdwhatsapppro';
        $this->tab = 'front_office_features';
        $this->version = '3.1.0';
        $this->author = 'Raditoweb.com';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->author_uri = 'https://raditoweb.com/';
        $this->displayName = $this->l('رادی واتساپ');
        $this->description = $this->l('جعبه گفت‌وگوی واتساپ با چند پشتیبان و دکمه پرسش درباره محصول');
        $this->ps_versions_compliancy = array('min' => '1.7', 'max' => _PS_VERSION_);

        $this->logFile = _PS_MODULE_DIR_ . $this->name . '/views/logs/LogFunction.log';
    }

    // =========================================================================
    // 3) Install / uninstall
    // =========================================================================

    public function install()
    {
        $Helper = new RadiWhatsAppHelper($this);

        $this->CreateTables();
        $Helper->InstallConfigurationModule($this);
        $Helper->registerTabsModule($this);

        return parent::install()
            && $this->registerHooksModule();
    }

    public function uninstall()
    {
        // Menu tabs are not data: always removed. The shared RaditoTab is released
        // (and deleted only when no other Radito module is left under it).
        RadiWhatsAppHelper::deRegisterTabsModule($this);
        RadiWhatsAppHelper::releaseRaditoParentTab($this);

        // Data (settings, tables, log, agent photos) only when the admin asked for it.
        if (Configuration::get($this->_conf . '_RemoveDataOnUninstall')) {
            RadiWhatsAppHelper::removeLogFile($this);
            RadiWhatsAppHelper::deleteConfigurationsModule($this);
            WhatsAppProModel::deleteAllAgentImages();
            $this->deleteTables();
        }
        return parent::uninstall();
    }

    /** PrestaShop disables every tab owned by the module: keep the shared menu out of it. */
    public function disable($force_all = false)
    {
        RadiWhatsAppHelper::ensureRaditoParentTab($this->name, false);
        return parent::disable($force_all);
    }

    public function enable($force_all = false)
    {
        RadiWhatsAppHelper::ensureRaditoParentTab($this->name);
        return parent::enable($force_all);
    }

    public function CreateTables()
    {
        $sqlFile = $this->PathModule() . 'sql/GlobalTables.php';
        if (file_exists($sqlFile)) {
            include $sqlFile;
        }
        return true;
    }

    public function deleteTables()
    {
        foreach ($this->_Tables() as $table) {
            $sql = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . $table . '`';
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }
        return true;
    }

    public static function _Tables($Prefix = false)
    {
        $tables = array(
            'Agents' => 'rd_whatsapppro',
        );
        if ($Prefix) {
            foreach ($tables as $k => $v) {
                $tables[$k] = _DB_PREFIX_ . $v;
            }
        }
        return $tables;
    }

    // =========================================================================
    // 4) Paths and log
    // =========================================================================

    public function PathModule($img = false, $front = false)
    {
        if ($front) {
            return __PS_BASE_URI__ . 'modules/' . $this->name;
        }
        if (!$img) {
            return _PS_MODULE_DIR_ . $this->name . '/';
        }
        return _PS_BASE_URL_ . __PS_BASE_URI__ . 'modules/' . $this->name;
    }

    public function setLogModule($toLog, $method = null, $lines = null)
    {
        $Helper = new RadiWhatsAppHelper($this);
        $Helper->setLogModule($this, $toLog, $method, $lines);
    }

    // =========================================================================
    // 5) Admin tabs (panel sidebar)
    // =========================================================================

    /**
     * Controller names are kept from the paid version (AdminWhatsAppPro*): live shops
     * already have these menu tabs, so they are never deleted and re-created.
     */
    public static function TabsModule()
    {
        $obj = new self();
        return array(
            'Panel' => array(
                'controller' => 'AdminWhatsAppProPanel',
                'title'      => $obj->TitleTab,
                'link'       => RadiWhatsAppHelper::adminLink('AdminWhatsAppProPanel'),
                'icon'       => 'icon-dashboard',
                'img'        => $obj->PathModule(true) . '/logo.png',
            ),
            'Agent' => array(
                'controller'  => 'AdminWhatsAppProAgent',
                'title'       => 'پشتیبان‌ها',
                'description' => 'افرادی که مشتری می‌تواند در واتساپ به آن‌ها پیام بدهد',
                'link'        => RadiWhatsAppHelper::adminLink('AdminWhatsAppProAgent'),
                'icon'        => 'icon-group',
                'color'       => 'green',
            ),
            'Box' => array(
                'controller'  => 'AdminWhatsAppProBox',
                'title'       => 'جعبه گفت‌وگو',
                'description' => 'متن، باز شدن خودکار، جای دکمه و صفحه‌هایی که جعبه در آن‌ها دیده می‌شود',
                'link'        => RadiWhatsAppHelper::adminLink('AdminWhatsAppProBox'),
                'icon'        => 'icon-comments',
                'color'       => 'blue',
            ),
            'Product' => array(
                'controller'  => 'AdminWhatsAppProProduct',
                'title'       => 'دکمه صفحه محصول',
                'description' => 'دکمه «سوالی درباره این محصول دارم» کنار دکمه افزودن به سبد',
                'link'        => RadiWhatsAppHelper::adminLink('AdminWhatsAppProProduct'),
                'icon'        => 'icon-shopping-cart',
                'color'       => 'orange',
            ),
            'Order' => array(
                'controller'  => 'AdminWhatsAppProOrder',
                'title'       => 'دکمه پیگیری سفارش',
                'description' => 'دکمه «پیگیری سفارش در واتساپ» در صفحه تأیید سفارش و جزئیات سفارش مشتری',
                'link'        => RadiWhatsAppHelper::adminLink('AdminWhatsAppProOrder'),
                'icon'        => 'icon-truck',
                'color'       => 'purple',
            ),
            'Setting' => array(
                'controller'  => 'AdminWhatsAppProSetting',
                'title'       => 'تنظیمات',
                'description' => 'روشن و خاموش کردن ماژول و تنظیمات کلی آن',
                'link'        => RadiWhatsAppHelper::adminLink('AdminWhatsAppProSetting'),
                'icon'        => 'icon-cogs',
            ),
        );
    }

    // =========================================================================
    // 6) Hooks
    // =========================================================================

    public function registerHooksModule()
    {
        return $this->registerHook('displayBackOfficeHeader')
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayFooter')
            && $this->registerHook('displayProductActions')
            && $this->registerHook('displayOrderConfirmation')
            && $this->registerHook('displayOrderDetail');
    }

    public function hookDisplayBackOfficeHeader()
    {
        foreach ($this->TabsModule() as $tab) {
            if (Tools::getValue('controller') == $tab['controller']
                || Tools::getValue('configure') == $this->name
            ) {
                $this->context->controller->addCSS($this->_path . 'core/views/css/admin.css');
                break;
            }
        }
    }

    public function hookDisplayHeader()
    {
        if (!Configuration::get($this->_conf . '_ActiveModule')) {
            return '';
        }

        $boxOnPage = $this->isBoxPage() && $this->boxAgents();
        $buttonOnPage = $this->isProductButtonPage() || $this->isOrderButtonPage();
        if (!$boxOnPage && !$buttonOnPage) {
            return '';
        }

        $this->context->controller->registerStylesheet(
            'rdwhatsapppro-front',
            'modules/' . $this->name . '/views/css/rdwhatsapppro.css',
            array('media' => 'all', 'priority' => 150)
        );
        if (!$boxOnPage) {
            return '';
        }

        $this->context->controller->registerJavascript(
            'rdwhatsapppro-front',
            'modules/' . $this->name . '/views/js/rdwPro.js',
            array('position' => 'bottom', 'priority' => 150)
        );
        Media::addJsDef(array(
            'rdwhatsapppro' => array(
                'autoOpen'    => (int)Configuration::get('rdwp_active_timer'),
                'delay'       => max(0, (int)Configuration::get('rdwp_timer_box')),
                'onceOnly'    => (int)Configuration::get('rdwp_active_cookie'),
                'cookieDays'  => max(1, (int)Configuration::get('rdwp_exp_cookie')),
                'mobile'      => (bool)$this->context->isMobile(),
                'greet'       => (int)$this->greetingActive(),
                'greetDelay'  => max(0, (int)Configuration::get('rdwp_greeting_delay')),
            ),
        ));

        $right = (bool)Configuration::get('rdwp_position_icon');
        $this->context->smarty->assign(array(
            'rdwp_side'   => $right ? 'right' : 'left',
            'rdwp_space'  => max(0, (int)Configuration::get('rdwp_side_space')),
            'rdwp_bottom' => max(0, (int)Configuration::get('rdwp_bottom_space')),
        ));
        return $this->display($this->PathModule(), 'views/templates/hook/FrontHeader.tpl');
    }

    public function hookDisplayFooter()
    {
        if (!Configuration::get($this->_conf . '_ActiveModule') || !$this->isBoxPage()) {
            return '';
        }
        $agents = $this->boxAgents();
        if (!$agents) {
            return '';
        }

        $this->context->smarty->assign(array(
            'rdwp_agents'    => $agents,
            'rdwp_title'     => (string)Configuration::get('rdwp_title_box'),
            'rdwp_subtitle'  => (string)Configuration::get('rdwp_sub_title_box'),
            'rdwp_side'      => Configuration::get('rdwp_position_icon') ? 'right' : 'left',
            'rdwp_img_dir'   => $this->_path . 'views/img/module/',
            'rdwp_greeting'  => $this->greetingActive() ? (string)Configuration::get('rdwp_greeting_text') : '',
        ));
        return $this->display($this->PathModule(), 'views/templates/hook/Footer.tpl');
    }

    public function hookDisplayProductActions($params)
    {
        if (!Configuration::get($this->_conf . '_ActiveModule') || !$this->isProductButtonPage()) {
            return '';
        }
        $phone = WhatsAppProModel::getButtonPhone((int)Configuration::get('rdwp_Select_Default_Employee'));
        if (!$phone) {
            return '';
        }
        $message = self::fillMessage(
            (string)Configuration::get('rdwp_Product_Message'),
            $this->productVariables(isset($params['product']) ? $params['product'] : null)
        );
        return $this->renderChatButton(
            $phone,
            $message,
            (string)Configuration::get('rdwp_Button_Product_Text'),
            'product'
        );
    }

    /** Order confirmation page (after payment). */
    public function hookDisplayOrderConfirmation($params)
    {
        return $this->orderButton(isset($params['order']) ? $params['order'] : null);
    }

    /** Order detail in the customer account (and guest tracking). */
    public function hookDisplayOrderDetail($params)
    {
        return $this->orderButton(isset($params['order']) ? $params['order'] : null);
    }

    // =========================================================================
    // 7) Default settings
    // =========================================================================

    /**
     * Keys are kept from the paid version (rdwp_*): live shops keep their settings.
     * Install adds only the missing ones (upgrade-3.1.0 adds the new visible
     * features switched off).
     */
    public function _configurationData()
    {
        return array(
            $this->_conf . '_SetErrorLog'           => 0,
            // 0 = an accidental uninstall keeps settings, agents and photos.
            $this->_conf . '_RemoveDataOnUninstall' => 0,
            $this->_conf . '_ActiveModule'          => 1,

            // Chat box
            'rdwp_title_box'      => 'پشتیبانی فروشگاه',
            'rdwp_sub_title_box'  => 'معمولاً در چند دقیقه پاسخ می‌دهیم',
            'rdwp_active_timer'   => 1,
            'rdwp_timer_box'      => 3000,
            'rdwp_active_cookie'  => 1,
            'rdwp_exp_cookie'     => 1,
            'rdwp_position_icon'  => 1,
            'rdwp_side_space'     => 50,
            'rdwp_bottom_space'   => 50,
            // 0 = offline agents shown dimmed with their next working time, 1 = hidden
            'rdwp_offline_mode'   => 0,

            // Greeting bubble next to the floating button
            'rdwp_greeting_active' => 1,
            'rdwp_greeting_text'   => 'سلام! سوالی دارید؟ در واتساپ پاسخ می‌دهیم.',
            'rdwp_greeting_delay'  => 5000,

            // Pages
            'rdwp_display_on_index'    => 1,
            'rdwp_display_on_product'  => 1,
            'rdwp_display_on_category' => 1,
            'rdwp_display_on_cms'      => 1,
            'rdwp_display_on_cart'     => 1,

            // Product page button
            'rdwp_Button_Product'          => 0,
            'rdwp_Button_Product_Text'     => 'سوالی درباره این محصول دارم',
            'rdwp_Select_Default_Employee' => 0,
            'rdwp_Product_Message'         => "سلام. درباره «{product_name}» سوالی داشتم.\n{product_url}",

            // Order tracking button
            'rdwp_Button_Order'      => 1,
            'rdwp_Button_Order_Text' => 'پیگیری سفارش در واتساپ',
            'rdwp_Order_Agent'       => 0,
            'rdwp_Order_Message'     => 'سلام. درباره سفارش {order_reference} سوالی داشتم.',
        );
    }

    // =========================================================================
    // 8) Configure entry point
    // =========================================================================

    public function getContent()
    {
        RadiWhatsAppHelper::ensureRaditoParentTab($this->name);
        RadiWhatsAppHelper::registerTabsModule($this);
        $tabs = $this->TabsModule();
        Tools::redirectAdmin(Context::getContext()->link->getAdminLink($tabs['Panel']['controller']));
    }

    // =========================================================================
    // 9) Module helpers
    // =========================================================================

    /** Is the chat box enabled for the current front page? */
    protected function isBoxPage()
    {
        $page = (string)Dispatcher::getInstance()->getController();
        $keys = self::PAGE_KEYS;
        return isset($keys[$page]) && Configuration::get($keys[$page]);
    }

    protected function isProductButtonPage()
    {
        return Configuration::get('rdwp_Button_Product')
            && Dispatcher::getInstance()->getController() === 'product';
    }

    protected function isOrderButtonPage()
    {
        if (!Configuration::get('rdwp_Button_Order')) {
            return false;
        }
        $page = isset($this->context->controller->php_self) ? (string)$this->context->controller->php_self : '';
        return in_array($page, array('order-confirmation', 'order-detail', 'guest-tracking'), true);
    }

    /** Agents for the chat box (offline ones dropped when the shop hides them). Cached per request. */
    protected function boxAgents()
    {
        static $agents = null;
        if ($agents === null) {
            $agents = WhatsAppProModel::getAgentsWithStatus((bool)Configuration::get('rdwp_offline_mode'));
            // Preselected: the first agent online, else the first one.
            $selected = 0;
            foreach ($agents as $i => $agent) {
                if ($agent['online']) {
                    $selected = $i;
                    break;
                }
            }
            foreach ($agents as $i => &$agent) {
                $agent['selected'] = ($i === $selected);
            }
            unset($agent);
        }
        return $agents;
    }

    protected function greetingActive()
    {
        return Configuration::get('rdwp_greeting_active')
            && trim((string)Configuration::get('rdwp_greeting_text')) !== '';
    }

    protected function orderButton($order)
    {
        if (!Configuration::get($this->_conf . '_ActiveModule')
            || !Configuration::get('rdwp_Button_Order')
            || !($order instanceof Order) || !Validate::isLoadedObject($order)
        ) {
            return '';
        }
        $phone = WhatsAppProModel::getButtonPhone((int)Configuration::get('rdwp_Order_Agent'));
        if (!$phone) {
            return '';
        }
        $customer = new Customer((int)$order->id_customer);
        $vars = array(
            '{order_reference}' => (string)$order->reference,
            '{order_id}'        => (string)(int)$order->id,
            '{order_total}'     => $this->formatPrice((float)$order->total_paid, new Currency((int)$order->id_currency)),
            '{customer_name}'   => Validate::isLoadedObject($customer) ? trim($customer->firstname . ' ' . $customer->lastname) : '',
        );
        return $this->renderChatButton(
            $phone,
            self::fillMessage((string)Configuration::get('rdwp_Order_Message'), $vars),
            (string)Configuration::get('rdwp_Button_Order_Text'),
            'order'
        );
    }

    /**
     * Variables of the product message.
     *
     * @param array|ArrayAccess|null $product Product as the theme has it (ProductLazyArray)
     * @return array
     */
    protected function productVariables($product)
    {
        $idLang = (int)$this->context->language->id;
        $get = function ($key) use ($product) {
            return (($product !== null) && isset($product[$key])) ? $product[$key] : null;
        };

        $idProduct = (int)($get('id_product') ?: Tools::getValue('id_product'));
        $name = (string)$get('name');
        if ($name === '') {
            $name = (string)Product::getProductName($idProduct, null, $idLang);
        }
        $url = (string)$get('url');
        if ($url === '' && $idProduct) {
            $url = $this->context->link->getProductLink($idProduct);
        }
        $price = (string)$get('price');
        if ($price === '' && $idProduct) {
            $price = $this->formatPrice(Product::getPriceStatic($idProduct), $this->context->currency);
        }
        $reference = (string)($get('reference_to_display') ?: $get('reference'));

        $combination = array();
        $attributes = $get('attributes');
        if (is_array($attributes)) {
            foreach ($attributes as $attribute) {
                if (!empty($attribute['group']) && isset($attribute['name'])) {
                    $combination[] = $attribute['group'] . ': ' . $attribute['name'];
                }
            }
        }

        return array(
            '{product_name}' => $name,
            '{product_url}'  => $url,
            '{price}'        => $price,
            '{reference}'    => $reference,
            '{combination}'  => implode('، ', $combination),
        );
    }

    /** Fills the variables of a message; empty lines left by empty variables are dropped. */
    public static function fillMessage($template, array $vars)
    {
        $text = strtr(str_replace("\r\n", "\n", (string)$template), $vars);
        $lines = array();
        foreach (explode("\n", $text) as $line) {
            $line = rtrim($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        return implode("\n", $lines);
    }

    protected function formatPrice($amount, $currency)
    {
        try {
            $locale = method_exists($this->context, 'getCurrentLocale') ? $this->context->getCurrentLocale() : null;
            if (!$locale && method_exists('Tools', 'getContextLocale')) {
                $locale = Tools::getContextLocale($this->context);
            }
            if ($locale) {
                return $locale->formatPrice($amount, $currency->iso_code);
            }
        } catch (\Throwable $e) {
            // No locale (e.g. outside a front request): plain number below.
        }
        $decimals = isset($currency->precision) ? (int)$currency->precision : 0;
        return number_format((float)$amount, $decimals) . ' ' . $currency->iso_code;
    }

    protected function renderChatButton($phone, $message, $text, $type)
    {
        $this->context->smarty->assign(array(
            'rdwp_link'    => self::chatLink($phone, $message, (bool)$this->context->isMobile()),
            'rdwp_text'    => $text,
            'rdwp_type'    => $type,
            'rdwp_img_dir' => $this->_path . 'views/img/module/',
        ));
        return $this->display($this->PathModule(), 'views/templates/hook/ChatButton.tpl');
    }

    /** WhatsApp link: the app on mobile, WhatsApp Web on desktop. */
    public static function chatLink($phone, $message, $mobile)
    {
        $phone = preg_replace('/\D+/', '', (string)$phone);
        $text = rawurlencode((string)$message);
        if ($mobile) {
            return 'https://wa.me/' . $phone . ($text !== '' ? '?text=' . $text : '');
        }
        return 'https://web.whatsapp.com/send?phone=' . $phone . ($text !== '' ? '&text=' . $text : '');
    }
}
