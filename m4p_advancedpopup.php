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

require_once __DIR__ . '/classes/M4pPopup.php';
require_once __DIR__ . '/classes/M4pPopupLead.php';
require_once __DIR__ . '/classes/M4pPopupMedia.php';

class M4p_AdvancedPopup extends Module
{
    public const CFG_MODULE_CSS = 'M4P_POPUP_MODULE_CSS';
    public const CFG_LIMIT_PER_IP = 'M4P_POPUP_LIMIT_PER_IP';
    public const CFG_LIMIT_PER_EMAIL = 'M4P_POPUP_LIMIT_PER_EMAIL';
    public const CFG_LIMIT_PER_SHOP = 'M4P_POPUP_LIMIT_PER_SHOP';
    public const CFG_LIMIT_MINUTES = 'M4P_POPUP_LIMIT_MINUTES';
    public const CFG_EMAIL_LABEL = 'M4P_POPUP_EMAIL_LABEL';
    public const CFG_EMAIL_PLACEHOLDER = 'M4P_POPUP_EMAIL_PLACEHOLDER';
    public const CFG_ACCOUNT_NOTE = 'M4P_POPUP_ACCOUNT_NOTE';
    public const CFG_SUCCESS = 'M4P_POPUP_SUCCESS';

    public const LIMIT_DEFAULTS = [
        self::CFG_LIMIT_PER_IP => 5,
        self::CFG_LIMIT_PER_EMAIL => 3,
        self::CFG_LIMIT_PER_SHOP => 300,
        self::CFG_LIMIT_MINUTES => 60,
    ];

    public const TEXT_KEYS = [self::CFG_EMAIL_LABEL, self::CFG_EMAIL_PLACEHOLDER, self::CFG_ACCOUNT_NOTE, self::CFG_SUCCESS];

    public function __construct()
    {
        $this->name = 'm4p_advancedpopup';
        $this->tab = 'front_office_features';
        $this->version = '2.0.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->trans('Popup campaigns', [], 'Modules.M4padvancedpopup.Admin');
        $this->description = $this->trans('Runs popup campaigns on the shop: your own HTML with a call to action, or a file sent for an e-mail address, shown after a delay or when the visitor is leaving.', [], 'Modules.M4padvancedpopup.Admin');
    }

    public function install(): bool
    {
        Configuration::updateValue(self::CFG_MODULE_CSS, 1);

        return parent::install()
            && $this->installConfiguration()
            && $this->installDb()
            && $this->installTab()
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('displayBeforeBodyClosingTag')
            && $this->registerHook('actionObjectM4pPopupAddAfter')
            && $this->registerHook('actionObjectM4pPopupUpdateAfter')
            && $this->registerHook('actionObjectM4pPopupDeleteAfter')
            && $this->registerHook('actionDeleteGDPRCustomer');
    }

    public function uninstall(): bool
    {
        Configuration::deleteByName(self::CFG_MODULE_CSS);
        foreach (array_merge(array_keys(self::LIMIT_DEFAULTS), self::TEXT_KEYS) as $key) {
            Configuration::deleteByName($key);
        }
        M4pPopupMedia::deleteAll();

        return $this->uninstallTab()
            && $this->uninstallDb()
            && parent::uninstall();
    }

    protected function installDb(): bool
    {
        $queries = [
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'm4p_popup` (
                `id_m4p_popup` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(255) NOT NULL,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `delay` INT UNSIGNED NOT NULL DEFAULT 3,
                `pages` VARCHAR(255) NOT NULL DEFAULT \'' . M4pPopup::DEFAULT_PAGES . '\',
                `repeat_days` INT UNSIGNED NOT NULL DEFAULT 0,
                `kind` VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::KIND_CONTENT . '\',
                `opens_on` VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::OPENS_DELAY . '\',
                `layout` VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::LAYOUT_DIALOG . '\',
                `audience` VARCHAR(16) NOT NULL DEFAULT \'' . M4pPopup::AUDIENCE_ALL . '\',
                `file` VARCHAR(255) NOT NULL DEFAULT \'\',
                `image` VARCHAR(255) NOT NULL DEFAULT \'\',
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `date_start` DATETIME NULL DEFAULT NULL,
                `date_end` DATETIME NULL DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_m4p_popup`),
                KEY `active` (`active`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'm4p_popup_lang` (
                `id_m4p_popup` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `title` VARCHAR(255) NOT NULL DEFAULT \'\',
                `content` TEXT,
                `cta_label` VARCHAR(255) NOT NULL DEFAULT \'\',
                `cta_url` VARCHAR(255) NOT NULL DEFAULT \'\',
                `tags` VARCHAR(255) NOT NULL DEFAULT \'\',
                `consent_label` TEXT,
                `newsletter_label` TEXT,
                `submit_label` VARCHAR(255) NOT NULL DEFAULT \'\',
                `note` TEXT,
                `file_title` VARCHAR(255) NOT NULL DEFAULT \'\',
                `mail_subject` VARCHAR(255) NOT NULL DEFAULT \'\',
                `mail_body` TEXT,
                PRIMARY KEY (`id_m4p_popup`, `id_lang`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;',
            M4pPopupLead::createTableSql(),
        ];

        foreach ($queries as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Writes the request limits and the form texts that are not set yet, so an upgrade keeps edited values.
     */
    public function installConfiguration(): bool
    {
        foreach (self::LIMIT_DEFAULTS as $key => $value) {
            if (!Configuration::hasKey($key) && !Configuration::updateValue($key, $value)) {
                return false;
            }
        }
        foreach (self::TEXT_KEYS as $key) {
            if (Configuration::hasKey($key)) {
                continue;
            }
            $values = [];
            foreach (Language::getLanguages(false) as $lang) {
                $values[(int) $lang['id_lang']] = $this->getDefaultTexts((string) $lang['locale'])[$key];
            }
            if (!Configuration::updateValue($key, $values)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Form texts used until they are changed in the settings; {email} stands for the visitor's address.
     *
     * @return array<string, string>
     */
    public function getDefaultTexts(?string $locale = null): array
    {
        return [
            self::CFG_EMAIL_LABEL => $this->trans('Business e-mail', [], 'Modules.M4padvancedpopup.Shop', $locale),
            self::CFG_EMAIL_PLACEHOLDER => $this->trans('e.g. orders@yourcompany.com', [], 'Modules.M4padvancedpopup.Shop', $locale),
            self::CFG_ACCOUNT_NOTE => $this->trans('We will send it to %email%.', ['%email%' => '{email}'], 'Modules.M4padvancedpopup.Shop', $locale),
            self::CFG_SUCCESS => $this->trans('Sent. Check your inbox at %email%.', ['%email%' => '{email}'], 'Modules.M4padvancedpopup.Shop', $locale),
        ];
    }

    /**
     * A form text in a language, or its default when the setting is empty.
     */
    public function getText(string $key, int $idLang, string $email = ''): string
    {
        $text = trim((string) Configuration::get($key, $idLang));
        if ('' === $text) {
            $text = $this->getDefaultTexts(Language::getLocaleById($idLang) ?: null)[$key] ?? '';
        }

        return str_replace('{email}', $email, $text);
    }

    public function getLimit(string $key): int
    {
        return max(1, (int) Configuration::get($key));
    }

    /**
     * Body of the e-mail with the file used until it is changed in the campaign;
     * {file_title}, {shop_name} and {shop_url} are filled in when it is sent.
     */
    public function getDefaultMailBody(?string $locale = null): string
    {
        return '<p>' . $this->trans('The file you asked for is attached to this e-mail.', [], 'Modules.M4padvancedpopup.Shop', $locale) . '</p>'
            . '<p>' . $this->trans('Questions about the range or deliveries? Reply to this message or visit %shop%.', ['%shop%' => '<a href="{shop_url}">{shop_name}</a>'], 'Modules.M4padvancedpopup.Shop', $locale) . '</p>';
    }

    protected function uninstallDb(): bool
    {
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . M4pPopupLead::TABLE . '`');
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'm4p_popup_lang`');
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'm4p_popup`');

        return true;
    }

    protected function installTab(): bool
    {
        if (Tab::getIdFromClassName('AdminM4pPopup')) {
            return true;
        }

        $tab = new Tab();
        $tab->class_name = 'AdminM4pPopup';
        $tab->module = $this->name;
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminParentModulesSf');
        $tab->icon = 'web_asset';
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[(int) $lang['id_lang']] = 'Popupy (M4P)';
        }

        return (bool) $tab->add();
    }

    protected function uninstallTab(): bool
    {
        $idTab = (int) Tab::getIdFromClassName('AdminM4pPopup');
        if ($idTab) {
            $tab = new Tab($idTab);

            return (bool) $tab->delete();
        }

        return true;
    }

    /**
     * Module page in the admin panel => redirect to the campaign list.
     */
    public function getContent(): void
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminM4pPopup'));
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if (!$this->getCampaigns()) {
            return;
        }

        if (Configuration::get(self::CFG_MODULE_CSS)) {
            $this->context->controller->registerStylesheet(
                'm4p-advancedpopup',
                'modules/' . $this->name . '/views/css/front.css',
                ['version' => (string) filemtime(__DIR__ . '/views/css/front.css')]
            );
        }
        $this->context->controller->registerJavascript(
            'm4p-advancedpopup',
            'modules/' . $this->name . '/views/js/front.js',
            ['position' => 'bottom', 'priority' => 200, 'version' => (string) filemtime(__DIR__ . '/views/js/front.js')]
        );
    }

    public function hookDisplayBeforeBodyClosingTag(array $params): string
    {
        $popups = $this->getCampaigns();
        if (!$popups) {
            return '';
        }

        $customer = $this->context->customer;
        $idLang = (int) $this->context->language->id;
        $this->context->smarty->assign([
            'm4p_popup_email_label' => $this->getText(self::CFG_EMAIL_LABEL, $idLang),
            'm4p_popup_email_placeholder' => $this->getText(self::CFG_EMAIL_PLACEHOLDER, $idLang),
            'm4p_popup_account_note' => $customer->isLogged() ? $this->getText(self::CFG_ACCOUNT_NOTE, $idLang, (string) $customer->email) : '',
            'm4p_popups' => $popups,
            'm4p_popup_request_url' => $this->context->link->getModuleLink($this->name, 'request', [], true),
            'm4p_popup_token' => Tools::getToken(false),
            'm4p_popup_customer_email' => $customer->isLogged() ? (string) $customer->email : '',
        ]);

        return $this->display(__FILE__, 'views/templates/hook/popup.tpl');
    }

    public function hookActionObjectM4pPopupAddAfter(): void
    {
        $this->purgePageCache();
    }

    public function hookActionObjectM4pPopupUpdateAfter(): void
    {
        $this->purgePageCache();
    }

    public function hookActionObjectM4pPopupDeleteAfter(array $params): void
    {
        $popup = $params['object'] ?? null;
        if ($popup instanceof M4pPopup) {
            M4pPopupMedia::deleteImage((string) $popup->image);
            M4pPopupMedia::deleteFile((string) $popup->file);
        }
        $this->purgePageCache();
    }

    /**
     * Right to erasure (psgdpr): removes the customer's file requests and their consents.
     *
     * @param array{email?: string}|Customer $customer
     */
    public function hookActionDeleteGDPRCustomer($customer): string
    {
        $email = is_array($customer) ? (string) ($customer['email'] ?? '') : (string) ($customer->email ?? '');
        if ('' !== $email) {
            M4pPopupLead::deleteByEmail($email);
        }

        return (string) json_encode(true);
    }

    /**
     * Campaigns for the current page; the result is shared by the media and the display hook.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getCampaigns(): array
    {
        static $campaigns;

        if (null === $campaigns) {
            $page = (string) ($this->context->controller->php_self ?? '');
            $campaigns = in_array($page, M4pPopup::PAGE_TYPES, true)
                ? M4pPopup::getForPage((int) $this->context->language->id, $page, (bool) $this->context->customer->isLogged())
                : [];
            foreach ($campaigns as &$campaign) {
                $campaign['picture'] = M4pPopupMedia::imageSources((string) $campaign['image']);
            }
            unset($campaign);
        }

        return $campaigns;
    }

    /**
     * Campaigns are rendered into cached templates, so a saved change has to drop that cache.
     */
    private function purgePageCache(): void
    {
        Tools::clearSmartyCache();
    }
}
