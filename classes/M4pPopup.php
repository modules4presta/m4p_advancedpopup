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

class M4pPopup extends ObjectModel
{
    /** Storefront page types (controller names) a campaign can be placed on. */
    public const PAGE_TYPES = [
        'index', 'category', 'product', 'cms', 'manufacturer', 'supplier', 'search',
        'best-sales', 'new-products', 'prices-drop', 'contact', 'stores', 'sitemap',
        'cart', 'pagenotfound',
    ];
    public const DEFAULT_PAGES = 'index';

    public const KIND_CONTENT = 'content';
    public const KIND_FILE = 'file';

    public const OPENS_DELAY = 'delay';
    public const OPENS_EXIT = 'exit';

    public const LAYOUT_DIALOG = 'dialog';
    public const LAYOUT_PANEL = 'panel';

    public const AUDIENCE_ALL = 'all';
    public const AUDIENCE_GUESTS = 'guests';
    public const AUDIENCE_CUSTOMERS = 'customers';

    /** @var int */
    public $id_m4p_popup;

    /** @var string Campaign label (panel only) */
    public $name;

    /** @var bool */
    public $active = true;

    /** @var int Delay before showing the popup (seconds) */
    public $delay = 3;

    /** @var string Page types it runs on, comma-separated values of PAGE_TYPES */
    public $pages = self::DEFAULT_PAGES;

    /** @var int Days before the same visitor sees it again; 0 = once per browser session */
    public $repeat_days = 0;

    /** @var string KIND_CONTENT (HTML and a button) or KIND_FILE (a file sent for an e-mail address) */
    public $kind = self::KIND_CONTENT;

    /** @var string OPENS_DELAY or OPENS_EXIT (leaving the page) */
    public $opens_on = self::OPENS_DELAY;

    /** @var string LAYOUT_DIALOG (centred) or LAYOUT_PANEL (side panel, a bottom sheet on phones) */
    public $layout = self::LAYOUT_DIALOG;

    /** @var string AUDIENCE_ALL, AUDIENCE_GUESTS or AUDIENCE_CUSTOMERS */
    public $audience = self::AUDIENCE_ALL;

    /** @var string Stored name of the file sent by e-mail (KIND_FILE) */
    public $file = '';

    /** @var string Stored name of the image shown above the content */
    public $image = '';

    /** @var int */
    public $position = 0;

    /** @var string|null Start date (NULL = no limit) - managed outside ObjectModel */
    public $date_start;

    /** @var string|null End date (NULL = no limit) - managed outside ObjectModel */
    public $date_end;

    /** @var string */
    public $date_add;

    /** @var string */
    public $date_upd;

    /** @var string Title (lang) */
    public $title;

    /** @var string HTML content (lang) */
    public $content;

    /** @var string CTA button label (lang) */
    public $cta_label;

    /** @var string CTA button URL (lang) */
    public $cta_url;

    /** @var string Short facts above the heading, separated with | (lang) */
    public $tags;

    /** @var string Required consent to send the file (lang) */
    public $consent_label;

    /** @var string Optional newsletter consent; empty hides it (lang) */
    public $newsletter_label;

    /** @var string Submit button label (lang) */
    public $submit_label;

    /** @var string Small print under the form (lang) */
    public $note;

    /** @var string File name shown to the customer and in the attachment (lang) */
    public $file_title;

    /** @var string Subject of the e-mail with the file; empty = the file name (lang) */
    public $mail_subject;

    /** @var string HTML body of the e-mail with the file; empty = the default text (lang) */
    public $mail_body;

    public static $definition = [
        'table' => 'm4p_popup',
        'primary' => 'id_m4p_popup',
        'multilang' => true,
        'fields' => [
            'name' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 255],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'delay' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'pages' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 255],
            'repeat_days' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'kind' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'opens_on' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'layout' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'audience' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'file' => ['type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 255],
            'image' => ['type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 255],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            // Language fields
            'title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'content' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
            'cta_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'cta_url' => ['type' => self::TYPE_STRING, 'lang' => true, 'size' => 255],
            'tags' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'consent_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml'],
            'newsletter_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml'],
            'submit_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'note' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml'],
            'file_title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'mail_subject' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isMailSubject', 'size' => 255],
            'mail_body' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
        ],
    ];

    /**
     * Enabled campaigns that have not ended, for a given language and page type, sorted by position.
     * The start date and the end date are checked again in the browser (`start`/`end` as Unix time):
     * full-page caches keep the HTML for hours, so a campaign must be in it before it starts.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getForPage(int $idLang, string $page, bool $isLogged): array
    {
        // Dates are entered in the shop's time zone, which is PHP's; MySQL's NOW() may run in another one.
        $sql = 'SELECT p.`id_m4p_popup` AS id, p.`delay`, p.`repeat_days`,
                p.`kind`, p.`opens_on`, p.`layout`, p.`file`, p.`image`,
                p.`date_start`, p.`date_end`,
                pl.`title`, pl.`content`, pl.`cta_label`, pl.`cta_url`,
                pl.`tags`, pl.`consent_label`, pl.`newsletter_label`, pl.`submit_label`, pl.`note`
            FROM `' . _DB_PREFIX_ . 'm4p_popup` p
            INNER JOIN `' . _DB_PREFIX_ . 'm4p_popup_lang` pl
                ON (pl.`id_m4p_popup` = p.`id_m4p_popup` AND pl.`id_lang` = ' . $idLang . ')
            WHERE p.`active` = 1
                AND (p.`date_end` IS NULL OR p.`date_end` >= \'' . pSQL(date('Y-m-d H:i:s')) . '\')
                AND FIND_IN_SET(\'' . pSQL($page) . '\', p.`pages`)
                AND p.`audience` IN (\'' . self::AUDIENCE_ALL . '\', \'' . ($isLogged ? self::AUDIENCE_CUSTOMERS : self::AUDIENCE_GUESTS) . '\')
                AND (p.`kind` <> \'' . self::KIND_FILE . '\' OR p.`file` <> \'\')
            ORDER BY p.`position` ASC, p.`id_m4p_popup` ASC';

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }

        foreach ($rows as &$row) {
            $row['start'] = $row['date_start'] ? (int) strtotime($row['date_start']) : 0;
            $row['end'] = $row['date_end'] ? (int) strtotime($row['date_end']) : 0;
            $row['tags'] = array_values(array_filter(array_map('trim', explode('|', (string) $row['tags']))));
        }

        return $rows;
    }
}
