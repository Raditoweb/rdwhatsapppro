<?php
/**
 * Upgrade to 3.0.0 – the paid version (2.x, license layer) becomes the free version.
 *
 * Kept: the agents table and photos, every rdwp_* setting, the menu tabs.
 * Runs on a zip upload over an installed module (install() does not).
 * Idempotent: adds only what is missing; every step logs and never aborts the others.
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_3_0_0($module)
{
    $dir = _PS_MODULE_DIR_ . $module->name . '/';
    $log = array();
    $steps = array(
        // Missing config keys only (e.g. _ActiveModule); saved settings are kept.
        'config' => function () use ($module) {
            return RadiWhatsAppHelper::InstallConfigurationModule($module);
        },
        // 2.x installed "remove data on uninstall" = 1 and its switch could not be saved:
        // back to the safe default (an accidental uninstall keeps the agents).
        'keep-data' => function () use ($module) {
            return Configuration::updateValue($module->_conf . '_RemoveDataOnUninstall', 0);
        },
        // Keys of the removed license / version check.
        'old-config' => function () use ($module) {
            foreach (array('_InternalLicense', '_LastVersionModule', '_LastVersion') as $suffix) {
                Configuration::deleteByName($module->_conf . $suffix);
            }
            return true;
        },
        // New tabs (Box, Product) only; also re-creates / re-parents the shared Radito menu.
        'tabs' => function () use ($module) {
            return RadiWhatsAppHelper::registerTabsModule($module);
        },
        // Existing tabs keep their id, only their menu names follow the new titles.
        'tab-names' => function () use ($module) {
            $names = array($module->name . 'ParentTab' => $module->TitleTab);
            foreach ($module->TabsModule() as $tab) {
                $names[$tab['controller']] = $tab['title'];
            }
            foreach ($names as $class => $title) {
                $id = (int)Tab::getIdFromClassName($class);
                if (!$id) {
                    continue;
                }
                $tab = new Tab($id);
                foreach (Language::getLanguages(false) as $lang) {
                    $tab->name[(int)$lang['id_lang']] = $title;
                }
                $tab->update();
            }
            return true;
        },
        // registerHook() skips hooks already registered.
        'hooks' => function () use ($module) {
            return $module->registerHooksModule();
        },
        // Files of 2.x that 3.0.0 no longer has (a zip upload never deletes files).
        'old-files' => function () use ($dir) {
            foreach (array(
                'vendor', 'core/css', 'core/js', 'core/views/Page/img', 'translations',
            ) as $old) {
                rdwp_upgrade_remove_tree($dir . $old);
            }
            foreach (array(
                'composer.json', 'config_fa.xml', 'logo.gif',
                'classes/WhatsAppModulePro.php',
                'core/views/modulePanel.tpl', 'core/views/Page/AboutLicense.tpl',
                'views/img/module/Whatsapp.gif', 'views/img/module/WhatsAppBTN.png',
            ) as $old) {
                if (is_file($dir . $old)) {
                    @unlink($dir . $old);
                }
            }
            // Sample files shipped in 2.x agents folder, only when no agent uses them.
            foreach (array('whatsapp_agent_952', 'favicon-32x32.png') as $old) {
                $used = (int)Db::getInstance()->getValue(
                    'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'rd_whatsapppro` WHERE `agent_image` = \'' . pSQL($old) . '\''
                );
                if (!$used && is_file($dir . 'views/img/agents/' . $old)) {
                    @unlink($dir . 'views/img/agents/' . $old);
                }
            }
            return true;
        },
        // Servers with opcache.validate_timestamps=0 would keep running the 2.x code.
        'opcache' => function () use ($dir) {
            if (!function_exists('opcache_invalidate')) {
                return true;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (strtolower($file->getExtension()) === 'php') {
                    @opcache_invalidate($file->getPathname(), true);
                }
            }
            return true;
        },
    );
    foreach ($steps as $name => $step) {
        try {
            $log[] = $name . ': ' . ($step() ? 'ok' : 'FAILED');
        } catch (\Throwable $e) {
            $log[] = $name . ': ' . get_class($e) . ' ' . $e->getMessage();
        }
    }
    @file_put_contents(
        $dir . 'views/logs/upgrade-3.0.0.log',
        date('Y-m-d H:i:s') . "\n" . implode("\n", $log) . "\n",
        FILE_APPEND
    );
    return true; // never block: PrestaShop would retry with the new files already on disk
}

/** Deletes a folder of the module and everything in it. */
function rdwp_upgrade_remove_tree($path)
{
    if (!is_dir($path)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($path);
}
