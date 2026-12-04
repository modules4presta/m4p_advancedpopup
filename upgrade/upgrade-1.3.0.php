<?php

declare(strict_types=1);

/**
 * m4p_advancedpopup
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Turns "home page / whole shop" into a list of page types, adds the e-mail subject and content per
 * campaign, and the request limits and form texts to the settings.
 */
function upgrade_module_1_3_0(M4p_AdvancedPopup $module): bool
{
    $db = Db::getInstance();
    $popupTable = _DB_PREFIX_ . 'm4p_popup';
    $langTable = _DB_PREFIX_ . 'm4p_popup_lang';
    $wholeShop = 'index,category,product,cms,manufacturer,supplier,search,best-sales,new-products,prices-drop,contact,stores,sitemap';

    if (!$db->execute('ALTER TABLE `' . $popupTable . '` MODIFY `pages` VARCHAR(255) NOT NULL DEFAULT \'' . M4pPopup::DEFAULT_PAGES . '\'')
        || !$db->execute('UPDATE `' . $popupTable . '` SET `pages` = \'index\' WHERE `pages` = \'home\'')
        || !$db->execute('UPDATE `' . $popupTable . '` SET `pages` = \'' . $wholeShop . '\' WHERE `pages` = \'all\'')) {
        return false;
    }

    $existing = array_column($db->executeS('SHOW COLUMNS FROM `' . $langTable . '`') ?: [], 'Field');
    $columns = [
        'mail_subject' => 'VARCHAR(255) NOT NULL DEFAULT \'\'',
        'mail_body' => 'TEXT',
    ];
    foreach ($columns as $column => $definition) {
        if (!in_array($column, $existing, true)
            && !$db->execute('ALTER TABLE `' . $langTable . '` ADD `' . $column . '` ' . $definition)) {
            return false;
        }
    }

    foreach (Language::getLanguages(false) as $lang) {
        $db->update('m4p_popup_lang', ['mail_subject' => '{file_title}'], '`id_lang` = ' . (int) $lang['id_lang'] . ' AND `mail_subject` = \'\'');
        $db->update(
            'm4p_popup_lang',
            ['mail_body' => pSQL($module->getDefaultMailBody((string) $lang['locale']), true)],
            '`id_lang` = ' . (int) $lang['id_lang'] . ' AND (`mail_body` IS NULL OR `mail_body` = \'\')'
        );
    }

    return $module->installConfiguration();
}
