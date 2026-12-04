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
 * Adds the campaign type, opening, layout and audience, the image and the file sent by e-mail, the form
 * texts, the table of file requests and the erasure hook.
 */
function upgrade_module_1_2_0(M4p_AdvancedPopup $module): bool
{
    $columns = [
        'm4p_popup' => [
            'kind' => 'VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::KIND_CONTENT . '\' AFTER `repeat_days`',
            'opens_on' => 'VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::OPENS_DELAY . '\' AFTER `kind`',
            'layout' => 'VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::LAYOUT_DIALOG . '\' AFTER `opens_on`',
            'audience' => 'VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::AUDIENCE_ALL . '\' AFTER `layout`',
            'file' => 'VARCHAR(255) NOT NULL DEFAULT \'\' AFTER `audience`',
            'image' => 'VARCHAR(255) NOT NULL DEFAULT \'\' AFTER `file`',
        ],
        'm4p_popup_lang' => [
            'tags' => 'VARCHAR(255) NOT NULL DEFAULT \'\'',
            'consent_label' => 'TEXT',
            'newsletter_label' => 'TEXT',
            'submit_label' => 'VARCHAR(255) NOT NULL DEFAULT \'\'',
            'note' => 'TEXT',
            'file_title' => 'VARCHAR(255) NOT NULL DEFAULT \'\'',
        ],
    ];

    $db = Db::getInstance();
    foreach ($columns as $table => $definitions) {
        $existing = array_column($db->executeS('SHOW COLUMNS FROM `' . _DB_PREFIX_ . $table . '`') ?: [], 'Field');
        foreach ($definitions as $column => $definition) {
            if (!in_array($column, $existing, true)
                && !$db->execute('ALTER TABLE `' . _DB_PREFIX_ . $table . '` ADD `' . $column . '` ' . $definition)) {
                return false;
            }
        }
    }

    return $db->execute(M4pPopupLead::createTableSql())
        && $module->registerHook('actionDeleteGDPRCustomer');
}
