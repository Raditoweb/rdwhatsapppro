<?php
/**
 * Upgrade to 3.1.0 – agent working hours, message variables, order tracking button,
 * greeting bubble.
 *
 * Database: column `agent_hours` added to `rd_whatsapppro` (existing rows: NULL =
 * always available). New settings; the new visible features (order button, greeting)
 * start switched off on an upgraded shop so its storefront does not change by itself.
 * Idempotent: every step logs and never aborts the others.
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_3_1_0($module)
{
    $dir = _PS_MODULE_DIR_ . $module->name . '/';
    $log = array();
    $steps = array(
        'schema' => function () {
            return WhatsAppProModel::ensureSchema();
        },
        // Unconditional: these features did not exist before 3.1.0, and a 2.x shop has just
        // got them "on" from upgrade-3.0.0 (it installs the current defaults).
        'features-off' => function () {
            return Configuration::updateValue('rdwp_Button_Order', 0)
                && Configuration::updateValue('rdwp_greeting_active', 0);
        },
        // The remaining new keys (texts, offline mode, message templates).
        'config' => function () use ($module) {
            return RadiWhatsAppHelper::InstallConfigurationModule($module);
        },
        // New tab: AdminWhatsAppProOrder.
        'tabs' => function () use ($module) {
            return RadiWhatsAppHelper::registerTabsModule($module);
        },
        'hooks' => function () use ($module) {
            return $module->registerHooksModule();
        },
        // Renamed in 3.1.0 (a zip upload never deletes files).
        'old-files' => function () use ($dir) {
            if (is_file($dir . 'views/templates/hook/ProductButton.tpl')) {
                @unlink($dir . 'views/templates/hook/ProductButton.tpl');
            }
            return true;
        },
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
        $dir . 'views/logs/upgrade-3.1.0.log',
        date('Y-m-d H:i:s') . "\n" . implode("\n", $log) . "\n",
        FILE_APPEND
    );
    return true; // never block: PrestaShop would retry with the new files already on disk
}
