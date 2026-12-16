<?php
/**
 * RadiWhatsAppFormTabs – settings pages made of inner tabs (one HelperForm per tab).
 * Shared by the Setting, Box, Product and Order pages.
 * The controller defines getConfigTabs(): list of ['target', 'title', 'submit', 'form'].
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

trait RadiWhatsAppFormTabs
{
    /** Saves the submitted tab, then renders every tab inside the module panel. */
    protected function renderFormTabs($controllerKey)
    {
        RadiWhatsAppHelper::MainDetailModule($this->module, $controllerKey);

        $messages = '';
        $activeInnerTab = Tools::getValue('rd_tab', '');

        foreach ($this->getConfigTabs() as $tab) {
            if (Tools::isSubmit('submitSaveThis_' . $tab['submit'])) {
                RadiWhatsAppHelper::setFieldsValue($tab['form']);
                $messages .= $this->module->displayConfirmation(sprintf($this->l('«%s» ذخیره شد.'), $tab['title']));
                $activeInnerTab = $tab['target'];
            }
        }

        $tabs = $this->getConfigTabs();
        if (!$activeInnerTab) {
            $activeInnerTab = $tabs[0]['target'];
        }

        $valueTabs = array();
        foreach ($tabs as $tab) {
            $formHtml = RadiWhatsAppHelper::coreHelperForm($tab['form'], $tab['submit']);
            if (stripos($formHtml, '<form') !== false) {
                $hidden = '<input type="hidden" name="rd_tab" value="' . htmlspecialchars($tab['target'], ENT_QUOTES, 'UTF-8') . '" />';
                $formHtml = preg_replace('/(<form[^>]*>)/i', '$1' . $hidden, $formHtml, 1);
            }
            $valueTabs[] = array(
                'target' => $tab['target'],
                'title'  => $tab['title'],
                'value'  => ($messages && $tab['target'] === $activeInnerTab ? $messages : '') . $formHtml,
            );
        }

        $this->context->smarty->assign('ActiveInnerTab', $activeInnerTab);
        $this->context->smarty->assign('ValueTab', $valueTabs);
        $content = $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->module->name . '/core/views/templates/modulePanel.tpl');
        $this->context->smarty->assign(array('content' => $content));
    }

    /** Values of a yes / no switch. */
    protected function yesNo($prefix)
    {
        return array(
            array('id' => $prefix . '_on', 'value' => 1, 'label' => $this->l('بله')),
            array('id' => $prefix . '_off', 'value' => 0, 'label' => $this->l('خیر')),
        );
    }
}
