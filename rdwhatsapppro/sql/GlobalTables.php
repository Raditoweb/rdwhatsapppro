<?php
/**
 * Module tables (paid-version structure plus `agent_hours` since 3.1.0: live shops keep their agents).
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'rd_whatsapppro` (
    `id_row` int(11) NOT NULL AUTO_INCREMENT,
    `agent_name` char(32) NOT NULL,
    `agent_phone` char(32) NOT NULL,
    `agent_department` char(32) NOT NULL,
    `agent_image` char(254) DEFAULT NULL,
    `agent_hours` varchar(255) DEFAULT NULL,
    `position` int(2) UNSIGNED NOT NULL DEFAULT 1,
    `active` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id_row`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;');

// Table kept from an older version (uninstall without data removal): add the new columns.
WhatsAppProModel::ensureSchema();
