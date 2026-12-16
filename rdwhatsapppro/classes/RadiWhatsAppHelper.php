<?php
/**
 * RadiWhatsAppHelper – هلپر مشترک ماژول
 *
 * Admin panel helpers shared by the module controllers.
 *
 * توسعه‌دهنده: Raditoweb.com
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

// Admin controller compatibility (PrestaShop 1.7 / 8 / 9).
/**
 * PrestaShop 1.7 / 8 / 9 compatibility for the module's admin controllers.
 * Every admin controller of the module adds `use RadiWhatsAppAdminCompat;`.
 * Signatures must match the PS 1.7 / 8 parent methods.
 */
trait RadiWhatsAppAdminCompat
{
    /**
     * Access gate, after PrestaShop's own login check (parent::init()) and before
     * postProcess() / AJAX / initContent(): the module's helper
     * decides (open for every employee with access to the menu).
     * Module controllers must not define init(); if one must, call parent::init() (this one).
     */
    public function init()
    {
        parent::init();
        RadiWhatsAppHelper::adminAccessGate($this);
    }

    /** PrestaShop 9 removed l() from AdminController / ModuleAdminController (fatal error). */
    protected function l($string, $class = null, $addslashes = false, $htmlentities = true)
    {
        $parent = get_parent_class($this);
        if ($parent && method_exists($parent, 'l')) {
            return parent::l($string, $class, $addslashes, $htmlentities);
        }
        // PrestaShop 9+: translate through the module (same dictionary as Module::l()).
        if (isset($this->module) && $this->module instanceof Module) {
            $specific = ($class === null || $class === false)
                ? preg_replace('/Controller$/', '', get_class($this))
                : $class;
            return $this->module->l($string, $specific);
        }
        return $string;
    }

    /** PrestaShop 9 removed ajaxDie(): output the value and stop, on every version. */
    protected function ajaxDie($value = null, $controller = null, $method = null)
    {
        $parent = get_parent_class($this);
        if ($parent && method_exists($parent, 'ajaxDie')) {
            parent::ajaxDie($value, $controller, $method);
        } else {
            $this->ajaxRender($value, $controller, $method ? $method : 'ajaxDie');
        }
        exit;
    }

    /**
     * What parent::initContent() already rendered (add/edit form, view or list, chosen by
     * initProcess()). ShowContent() returns it instead of rendering again: a second
     * renderForm() wraps a $fields_form set in the constructor twice (empty form) and a
     * second renderList() repeats the list queries and row actions.
     */
    protected function rdRenderedContent()
    {
        $content = (string)$this->content;
        if (trim($content) === '') {
            return '';
        }
        $this->content = '';
        return $content;
    }
}

class RadiWhatsAppHelper
{
    public $module;
    public $context;

    public function __construct($module = null)
    {
        $this->module = is_object($module) ? $module : (is_string($module) && class_exists($module) ? new $module() : null);
        $this->context = Context::getContext();
    }

    // -------------------------------------------------------------------------
    // HelperForm
    // -------------------------------------------------------------------------

    /**
     * Admin access gate, called by AdminCompat::init(): always open in this module.
     */
    /**
     * Admin link that never fails: empty without an admin context (command line,
     * PrestaShop's own installer), where TabsModule() is only read for names.
     */
    public static function adminLink($controller)
    {
        $context = Context::getContext();
        if (empty($context->link) || empty($context->employee) || empty($context->employee->id)) {
            return '';
        }
        return $context->link->getAdminLink($controller);
    }

    public static function adminAccessGate($controller)
    {
        return;
    }

    public static function coreHelperForm($Form, $submit, $fields_value = null)
    {
        $helper = new HelperForm();
        $helper->default_form_language = (int)Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int)Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->submit_action = 'submitSaveThis_' . $submit;
        $helper->toolbar_scroll = true;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = array(
            'fields_value' => empty($fields_value) ? self::getFieldsValue($Form) : $fields_value,
            'languages' => Context::getContext()->controller->getLanguages(),
        );
        return $helper->generateForm($Form);
    }

    public static function getFieldsValue($forms)
    {
        $result = array();
        foreach ($forms as $form) {
            if (empty($form['form']['input'])) {
                continue;
            }
            foreach ($form['form']['input'] as $input) {
                if (empty($input['name'])) {
                    continue; // e.g. 'html' blocks without a field
                }
                $name = $input['name'];
                if (!empty($input['lang'])) {
                    foreach (Context::getContext()->controller->getLanguages() as $language) {
                        $id_lang = $language['id_lang'];
                        $result[$name][$id_lang] = Tools::getValue($name . '_' . $id_lang, Configuration::get($name, $id_lang));
                    }
                } elseif (isset($input['type']) && $input['type'] == 'categories') {
                    $result[$name] = Tools::getValue($name, explode(',', (string)Configuration::get($name)));
                } else {
                    $result[$name] = Tools::getValue($name, Configuration::get($name));
                }
            }
        }
        return $result;
    }

    public static function setFieldsValue($Forms)
    {
        $result = array();
        foreach ($Forms as $form) {
            if (empty($form['form']['input'])) {
                continue;
            }
            foreach ($form['form']['input'] as $input) {
                $is_html = !empty($input['autoload_rte']);
                if (empty($input['name'])) {
                    continue; // e.g. 'html' blocks without a field
                }
                $name = $input['name'];
                if (!empty($input['lang'])) {
                    // Multilingual field: one value per language ("name_idLang" inputs).
                    $values = array();
                    foreach (Language::getLanguages(false) as $language) {
                        $id_lang = (int)$language['id_lang'];
                        $values[$id_lang] = (string)Tools::getValue($name . '_' . $id_lang, '');
                    }
                    $result[$name] = Configuration::updateValue($name, $values, $is_html);
                } elseif (isset($input['type']) && $input['type'] == 'categories') {
                    $Categories = Tools::getValue($name);
                    $result[$name] = Configuration::updateValue($name, implode(',', is_array($Categories) && $Categories ? $Categories : array(0)));
                } else {
                    $result[$name] = Configuration::updateValue($name, Tools::getValue($name), $is_html);
                }
            }
        }
        return $result;
    }

    // -------------------------------------------------------------------------
    // تب‌ها و نصب/حذف
    // -------------------------------------------------------------------------

    public static function registerTabsModule($module)
    {
        if (!self::installTab($module->name, $module->TitleTab, $module->name . 'ParentTab')) {
            return false;
        }
        foreach ($module->TabsModule() as $tab) {
            if (!self::installTabController($module->name, $tab['controller'], $tab['title'])) {
                return false;
            }
        }
        return true;
    }

    public static function deRegisterTabsModule($module)
    {
        foreach ($module->TabsModule() as $tab) {
            self::uninstallTab($tab['controller']);
        }
        self::uninstallTab($module->name . 'ParentTab');
        return true;
    }

    public static function InstallConfigurationModule($module)
    {
        foreach ($module->_configurationData() as $key => $value) {
            // Add missing keys only: a reinstall after an uninstall that kept the data
            // (_RemoveDataOnUninstall = 0) must not reset the saved settings.
            if ((int)Configuration::getIdByName($key)) {
                continue;
            }
            if (!Configuration::updateValue($key, $value)) {
                return false;
            }
        }
        return true;
    }

    public static function deleteConfigurationsModule($module)
    {
        foreach ($module->_configurationData() as $configuration => $val) {
            Configuration::deleteByName($configuration);
        }
        return true;
    }

    // Shared Raditoweb parent menu (RaditoTab).
    /**
     * Shared parent menu "ماژول های تیم رادیتو" (class RaditoTab).
     *
     * It must not belong to any module: PrestaShop deletes (uninstall) or disables
     * (disable) every tab whose `module` column is the module's name, which used to
     * take the whole Radito menu down with the module that created it first.
     * Self-healing: creates the tab if missing, releases its ownership, re-activates
     * it and re-attaches "{module}ParentTab" tabs that lost their parent.
     *
     * $create = false (used by disable()): never build a new RaditoTab. PrestaShop's
     * Module::uninstall() calls disable(true) after our uninstall() released and
     * deleted the menu; creating it there left an empty menu behind.
     *
     * @return int id_tab of RaditoTab (0 on failure, or missing with $create = false)
     */
    public static function ensureRaditoParentTab($ModuleName = '', $create = true)
    {
        $db = Db::getInstance();
        $tabId = (int)$db->getValue('SELECT `id_tab` FROM `' . _DB_PREFIX_ . 'tab` WHERE `class_name` = \'RaditoTab\'');
        if (!$tabId && !$create) {
            return 0;
        }
        if (!$tabId) {
            $id_parents = version_compare(_PS_VERSION_, '1.7.0.1', '<') ? 0 : (int)Tab::getIdFromClassName('default');
            $parent_tab = new Tab();
            $parent_tab->name = array();
            foreach (Language::getLanguages(false) as $lang) {
                $parent_tab->name[$lang['id_lang']] = 'ماژول های تیم رادیتو';
            }
            $parent_tab->class_name = 'RaditoTab';
            $parent_tab->id_parent = $id_parents;
            // Created like before (proven on PS 1.7 – 8), ownership is released right below.
            $parent_tab->module = $ModuleName;
            $parent_tab->icon = 'settings';
            $parent_tab->active = 1;
            if (!$parent_tab->add()) {
                return 0;
            }
            $tabId = (int)$parent_tab->id;
        }
        $db->update('tab', array('module' => '', 'active' => 1), '`id_tab` = ' . (int)$tabId);

        // Re-attach "{module}ParentTab" tabs whose parent was deleted by an older version.
        $orphans = $db->executeS(
            'SELECT t.`id_tab` FROM `' . _DB_PREFIX_ . 'tab` t
             LEFT JOIN `' . _DB_PREFIX_ . 'tab` p ON p.`id_tab` = t.`id_parent`
             WHERE t.`id_parent` > 0 AND p.`id_tab` IS NULL
               AND t.`module` <> \'\' AND t.`class_name` = CONCAT(t.`module`, \'ParentTab\')'
        );
        foreach ((array)$orphans as $row) {
            $db->update('tab', array('id_parent' => (int)$tabId), '`id_tab` = ' . (int)$row['id_tab']);
        }
        return $tabId;
    }

    /**
     * Uninstall: keep RaditoTab out of PrestaShop's "delete this module's tabs" step,
     * and delete it only when no other module still has a tab under it.
     */
    public static function releaseRaditoParentTab($module)
    {
        $db = Db::getInstance();
        $tabId = (int)$db->getValue('SELECT `id_tab` FROM `' . _DB_PREFIX_ . 'tab` WHERE `class_name` = \'RaditoTab\'');
        if (!$tabId) {
            return true;
        }
        $db->update('tab', array('module' => ''), '`id_tab` = ' . (int)$tabId);
        $others = (int)$db->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'tab`
             WHERE `id_parent` = ' . (int)$tabId . '
               AND (`module` IS NULL OR `module` <> \'' . pSQL($module->name) . '\')'
        );
        if (!$others) {
            $tab = new Tab($tabId);
            return (bool)$tab->delete();
        }
        return true;
    }

    public static function installTab($ModuleName, $TitleTab, $ClassModule)
    {
        $tabId = self::ensureRaditoParentTab($ModuleName);
        if (!$tabId) {
            return false;
        }
        // Never duplicate: an existing tab is only moved under RaditoTab.
        $existing = (int)Tab::getIdFromClassName($ClassModule);
        if ($existing) {
            Db::getInstance()->update('tab', array('id_parent' => (int)$tabId), '`id_tab` = ' . $existing);
            return true;
        }
        $tab = new Tab();
        $tab->id_parent = $tabId;
        $tab->name = array();
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[$lang['id_lang']] = $TitleTab;
        }
        $tab->class_name = $ClassModule;
        $tab->module = $ModuleName;
        $tab->active = 1;
        return (bool)$tab->add();
    }

    public static function installTabController($ModuleName, $ClassModule, $name)
    {
        if ((int)Tab::getIdFromClassName($ClassModule)) {
            return true;
        }
        $tab = new Tab();
        $tab->active = 1;
        $tab->module = $ModuleName;
        $tab->class_name = $ClassModule;
        $tab->id_parent = (int)Tab::getIdFromClassName($ModuleName . 'ParentTab');
        $tab->name = array();
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[$lang['id_lang']] = $name;
        }
        return (bool)$tab->add();
    }

    public static function uninstallTab($ClassModule)
    {
        $id_tab = (int)Tab::getIdFromClassName($ClassModule);
        if ($id_tab) {
            $tab = new Tab($id_tab);
            return $tab->delete();
        }
        return true;
    }

    // -------------------------------------------------------------------------
    // رندر پنل
    // -------------------------------------------------------------------------

    public static function MainDetailModule($module, $Controller = '')
    {
        $context = Context::getContext();
        self::assignPanelUI($module, $Controller);
        $context->smarty->assign('FooterModule', self::footerModule($module));
        $context->smarty->assign('DetailTabsModule', self::DetailTabsModule($module));
    }

    public static function DetailTabsModule($module)
    {
        return array(
            'VersionModule' => array(
                'title' => 'نسخه فعلی : ' . $module->version,
                'Class' => '',
                'link'  => '#',
                'icon'  => 'icon-code',
            ),
            'Support' => array(
                'title' => 'پشتیبانی',
                'Class' => '',
                'link'  => 'https://raditoweb.com/support',
                'icon'  => 'icon-medkit',
            ),
            'Website' => array(
                'title' => 'وب‌سایت رادیتو وب',
                'Class' => '',
                'link'  => 'https://raditoweb.com',
                'icon'  => 'icon-globe',
            ),
        );
    }

    // Panel UI (sidebar, dashboard).
    // -------------------------------------------------------------------------
    // Panel UI: sidebar, page header, module-off bar, Panel dashboard.
    // Optional TabsModule() keys (all have defaults, old modules keep working):
    //   description : one line under the page title and on the dashboard card
    //   color       : blue|green|orange|purple|teal|pink|red|slate (default: by position)
    //   group       : sidebar heading for long menus (e.g. 'امکانات', 'گزارش‌ها')
    //   dashboard   : false hides the tab from the Panel cards (Panel itself never shows)
    // -------------------------------------------------------------------------

    /** Accent colours given in order to tabs without their own `color`. */
    public static $tabColors = array('blue', 'green', 'orange', 'purple', 'teal', 'pink');

    /**
     * TabsModule() with every UI key filled in.
     * Only the Panel shows an image (the module logo); every other tab shows its icon.
     */
    public static function prepareTabs($module)
    {
        $tabs = array();
        $i = 0;
        foreach ($module->TabsModule() as $key => $tab) {
            $isPanel = ($key === 'Panel');
            $tab += array(
                'description' => '', 'group' => '', 'icon' => '', 'img' => '', 'extra' => '', 'color' => '',
            );
            if ($tab['color'] === '') {
                if ($isPanel) {
                    $tab['color'] = 'brand';
                } elseif ($key === 'Setting') {
                    $tab['color'] = 'slate';
                } else {
                    $tab['color'] = self::$tabColors[$i % count(self::$tabColors)];
                    ++$i;
                }
            }
            if (!$isPanel && $tab['icon'] !== '') {
                $tab['img'] = '';
            }
            if ($tab['icon'] === '' && $tab['img'] === '') {
                $tab['icon'] = 'icon-puzzle-piece';
            }
            $tab['dashboard'] = $isPanel ? false : (!isset($tab['dashboard']) || (bool)$tab['dashboard']);
            $tab['key'] = $key;
            $tabs[$key] = $tab;
        }
        return $tabs;
    }

    /** true / false from `<conf>_ActiveModule`; null when the module has no such key. */
    public static function getModuleActiveState($module)
    {
        if (empty($module->_conf)) {
            return null;
        }
        $value = Configuration::get($module->_conf . '_ActiveModule');
        return ($value === false || $value === null) ? null : (bool)$value;
    }

    /** Sidebar, header and module-off bar for one admin page. */
    public static function assignPanelUI($module, $Controller = '')
    {
        $context = Context::getContext();
        $tabs = self::prepareTabs($module);
        $context->smarty->assign(array(
            'TabsModule'    => $tabs,
            'ActiveTab'     => isset($tabs[$Controller]) ? $tabs[$Controller]['controller'] : '',
            'ActiveTabKey'  => $Controller,
            'ModuleActive'  => self::getModuleActiveState($module),
            'SettingLink'   => isset($tabs['Setting']['link']) ? $tabs['Setting']['link'] : '',
            'ValueTabPlain' => false,
        ));
        $context->smarty->assign('HeaderModule', self::headerModule($module, $Controller, $tabs));
        return $tabs;
    }

    public static function headerModule($module, $Controller = '', $tabs = null)
    {
        $context = Context::getContext();
        if ($tabs === null) {
            $tabs = self::prepareTabs($module);
        }
        $tab = isset($tabs[$Controller]) ? $tabs[$Controller] : null;
        $isPanel = ($Controller === 'Panel');
        $text = $tab ? $tab['description'] : '';
        if ($text === '' && $isPanel) {
            $text = $module->description;
        }
        $context->smarty->assign(array(
            'HeaderTitle'      => $tab ? $tab['title'] : $module->displayName,
            'HeaderText'       => $text,
            'HeaderIcon'       => $tab ? $tab['icon'] : '',
            'HeaderImg'        => $tab ? $tab['img'] : '',
            'HeaderIsPanel'    => $isPanel,
            'HeaderModuleName' => $module->displayName,
            'HeaderPanelLink'  => (!$isPanel && isset($tabs['Panel']['link'])) ? $tabs['Panel']['link'] : '',
            'HeaderVersion'    => $module->version,
        ));
        if (file_exists($module->PathModule() . 'core/views/Page/HeaderModule.tpl')) {
            return $module->display($module->PathModule(), 'core/views/Page/HeaderModule.tpl');
        }
        return '<div class="rd-header"><strong>' . htmlspecialchars($module->displayName, ENT_QUOTES, 'UTF-8') . '</strong></div>';
    }

    /**
     * Panel page: status, one card per feature tab, module intro, then $extra
     * (e.g. Raditoweb news). Works offline: everything except $extra is local.
     * Intro: the module description, plus views/templates/admin/panel_intro.tpl when present.
     */
    public static function renderDashboard($module, $extra = '')
    {
        $context = Context::getContext();
        $cards = array();
        foreach (self::prepareTabs($module) as $tab) {
            if ($tab['dashboard']) {
                $cards[] = $tab;
            }
        }
        $intro = '';
        if (file_exists($module->PathModule() . 'views/templates/admin/panel_intro.tpl')) {
            $intro = $module->display($module->PathModule(), 'views/templates/admin/panel_intro.tpl');
        }
        $tabs = $module->TabsModule();
        $context->smarty->assign(array(
            'DashCards'       => $cards,
            'DashDescription' => $module->description,
            'DashIntro'       => $intro,
            'DashExtra'       => trim((string)$extra),
            'DashVersion'     => $module->version,
            'ModuleActive'    => self::getModuleActiveState($module),
            'SettingLink'     => isset($tabs['Setting']['link']) ? $tabs['Setting']['link'] : '',
            'ValueTabPlain'   => true,
        ));
        return $context->smarty->fetch($module->PathModule() . 'core/views/templates/moduleDashboard.tpl');
    }
    // [/SHARED PanelUI]

    public static function footerModule($module)
    {
        $context = Context::getContext();
        $context->smarty->assign('link_module', 'https://raditoweb.com/');
        $footerTpl = $module->PathModule() . 'core/views/Page/FooterModule.tpl';
        if (file_exists($footerTpl)) {
            return $module->display($module->PathModule(), 'core/views/Page/FooterModule.tpl');
        }
        return '';
    }

    // -------------------------------------------------------------------------
    // لاگ
    // -------------------------------------------------------------------------

    public static function setLogModule($module, $toLog, $method = null, $lines = null)
    {
        $Obj = is_object($module) ? $module : new $module();
        if (!Configuration::get($Obj->_conf . '_SetErrorLog')) {
            return;
        }
        $logFile = !empty($Obj->logFile) ? $Obj->logFile : (_PS_MODULE_DIR_ . $Obj->name . '/views/logs/LogFunction.log');
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents(
            $logFile,
            date('Y-m-d H:i:s') . ' === ' . $method . ':' . $lines . ' === ' . $toLog . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
        @chmod($logFile, 0600);
    }

    public static function removeLogFile($module)
    {
        $Obj = is_object($module) ? $module : new $module();
        if (!empty($Obj->logFile) && file_exists($Obj->logFile)) {
            return @unlink($Obj->logFile);
        }
        return true;
    }
}
